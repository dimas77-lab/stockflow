<?php

namespace App\Jobs;

use App\Models\ExportLog;
use App\Services\OrderExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ExportOrdersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $exportLogId,
    ) {}

    public function handle(OrderExportService $orderExportService): void
    {
        $log = ExportLog::query()->find($this->exportLogId);

        if (! $log) {
            return;
        }

        try {
            $orderExportService->export($log);
        } catch (Throwable $e) {
            $log->forceFill([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ])->save();

            throw $e;
        }
    }
}
