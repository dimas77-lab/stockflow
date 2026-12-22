<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StockMovementResource;
use App\Services\StockMovementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function __construct(
        private readonly StockMovementService $stockMovementService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $movements = $this->stockMovementService->paginate(
            search: $request->string('search')->toString() ?: null,
            perPage: (int) $request->integer('per_page', 10),
            productId: $request->string('product_id')->toString() ?: null,
            type: $request->string('type')->toString() ?: null,
        );

        return StockMovementResource::collection($movements)->response();
    }
}
