<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderExportRequest;
use App\Http\Resources\ExportLogResource;
use App\Models\ExportLog;
use App\Services\OrderExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __construct(
        private readonly OrderExportService $orderExportService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $logs = ExportLog::query()->where('user_id', $request->user()->id)->latest()->paginate((int) $request->integer('per_page', 10));

        return ExportLogResource::collection($logs)->response();
    }

    public function store(OrderExportRequest $request): JsonResponse
    {
        $data = $request->validated();
        $log = $this->orderExportService->queueExport(
            $data['date_from'] ?? null,
            $data['date_to'] ?? null,
            $data['format'],
            (string) $request->user()->id,
        );

        return (new ExportLogResource($log))->response()->setStatusCode(202);
    }

    public function download(Request $request, ExportLog $exportLog): StreamedResponse|JsonResponse
    {
        if ($exportLog->status !== 'completed' || ! $exportLog->file_path) {
            return response()->json(['message' => 'Export is not ready.'], 409);
        }

        if (! Storage::disk('local')->exists($exportLog->file_path)) {
            return response()->json(['message' => 'Export file not found.'], 404);
        }

        return Storage::disk('local')->download($exportLog->file_path);
    }
}
