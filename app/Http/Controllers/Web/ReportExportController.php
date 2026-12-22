<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderExportRequest;
use App\Models\ExportLog;
use App\Services\OrderExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __construct(
        private readonly OrderExportService $orderExportService,
    ) {}

    public function store(OrderExportRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->orderExportService->queueExport(
            $data['date_from'] ?? null,
            $data['date_to'] ?? null,
            $data['format'],
            (string) $request->user()->id,
        );

        return back()->with('success', 'Export queued.');
    }

    public function download(Request $request, ExportLog $exportLog): StreamedResponse|RedirectResponse
    {
        if ($exportLog->status !== 'completed' || ! $exportLog->file_path) {
            return back()->with('error', 'Export is not ready.');
        }

        if (! Storage::disk('local')->exists($exportLog->file_path)) {
            return back()->with('error', 'Export file not found.');
        }

        return Storage::disk('local')->download($exportLog->file_path);
    }
}
