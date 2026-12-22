<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Jobs\ExportOrdersJob;
use App\Models\ExportLog;
use App\Models\Order;
use Illuminate\Support\Facades\Storage;

class OrderExportService
{
    public function queueExport(?string $dateFrom, ?string $dateTo, string $format, string $userId): ExportLog
    {
        $format = strtolower($format);
        if (! in_array($format, ['csv', 'xlsx'], true)) {
            throw new \DomainException('Unsupported export format.');
        }

        $log = ExportLog::query()->create([
            'user_id' => $userId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'format' => $format,
            'status' => 'queued',
            'file_path' => null,
            'error_message' => null,
        ]);

        ExportOrdersJob::dispatch((string) $log->id);

        return $log;
    }

    public function export(ExportLog $log): string
    {
        $log->forceFill(['status' => 'processing', 'error_message' => null])->save();

        $directory = 'exports';
        Storage::disk('local')->makeDirectory($directory);

        $filename = sprintf(
            'orders_%s_%s.%s',
            now()->format('Ymd_His'),
            $log->id,
            $log->format === 'xlsx' ? 'xlsx' : 'csv',
        );
        $relativePath = $directory.'/'.$filename;
        $fullPath = Storage::disk('local')->path($relativePath);

        $query = Order::query()
            ->with(['user', 'items'])
            ->when($log->date_from, fn ($q) => $q->whereDate('created_at', '>=', $log->date_from))
            ->when($log->date_to, fn ($q) => $q->whereDate('created_at', '<=', $log->date_to))
            ->orderBy('created_at')
            ->orderBy('id');

        if ($log->format === 'xlsx') {
            $this->writeXlsx($query, $fullPath);
        } else {
            $this->writeCsv($query, $fullPath);
        }

        $log->forceFill([
            'status' => 'completed',
            'file_path' => $relativePath,
            'error_message' => null,
        ])->save();

        return $relativePath;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Order>  $query
     */
    private function writeCsv($query, string $fullPath): void
    {
        $handle = fopen($fullPath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open export file for writing.');
        }

        // UTF-8 BOM for Excel compatibility.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'Order Number',
            'Date',
            'Status',
            'Customer Name',
            'Customer Email',
            'Customer Phone',
            'Sales User',
            'Items Count',
            'Subtotal',
            'Grand Total',
        ]);

        $query->chunkById(200, function ($orders) use ($handle): void {
            foreach ($orders as $order) {
                $status = $order->status instanceof OrderStatus ? $order->status->value : (string) $order->status;
                fputcsv($handle, [
                    $order->order_number,
                    optional($order->created_at)->format('Y-m-d H:i:s'),
                    $status,
                    $order->customer_name,
                    $order->customer_email,
                    $order->customer_phone,
                    $order->user?->name,
                    $order->items->count(),
                    (string) $order->subtotal,
                    (string) $order->grand_total,
                ]);
            }
        });

        fclose($handle);
    }

    /**
     * Minimal XLSX writer (no external dependency). Uses inline strings.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Order>  $query
     */
    private function writeXlsx($query, string $fullPath): void
    {
        $rows = [];
        $rows[] = ['Order Number', 'Date', 'Status', 'Customer Name', 'Customer Email', 'Customer Phone', 'Sales User', 'Items Count', 'Subtotal', 'Grand Total'];

        $query->chunkById(200, function ($orders) use (&$rows): void {
            foreach ($orders as $order) {
                $status = $order->status instanceof OrderStatus ? $order->status->value : (string) $order->status;
                $rows[] = [
                    (string) $order->order_number,
                    (string) optional($order->created_at)->format('Y-m-d H:i:s'),
                    (string) $status,
                    (string) $order->customer_name,
                    (string) ($order->customer_email ?? ''),
                    (string) ($order->customer_phone ?? ''),
                    (string) ($order->user?->name ?? ''),
                    (string) $order->items->count(),
                    (string) $order->subtotal,
                    (string) $order->grand_total,
                ];
            }
        });

        $sheetXml = $this->buildSheetXml($rows);
        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Orders" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';

        $zip = new \ZipArchive();
        if ($zip->open($fullPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to create XLSX file.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function buildSheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        $rowNum = 1;
        foreach ($rows as $row) {
            $xml .= '<row r="'.$rowNum.'">';
            $colNum = 1;
            foreach ($row as $value) {
                $cellRef = $this->columnLetter($colNum).$rowNum;
                $escaped = htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $xml .= '<c r="'.$cellRef.'" t="inlineStr"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
                $colNum++;
            }
            $xml .= '</row>';
            $rowNum++;
        }

        $xml .= '</sheetData></worksheet>';

        return $xml;
    }

    private function columnLetter(int $columnNumber): string
    {
        $letter = '';
        while ($columnNumber > 0) {
            $columnNumber--;
            $letter = chr(65 + ($columnNumber % 26)).$letter;
            $columnNumber = intdiv($columnNumber, 26);
        }

        return $letter;
    }
}