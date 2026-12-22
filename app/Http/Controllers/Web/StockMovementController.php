<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockMovementController extends Controller
{
    public function __construct(
        private readonly StockMovementService $stockMovementService,
    ) {}

    public function index(Request $request): Response
    {
        $movements = $this->stockMovementService->paginate(
            search: $request->string('search')->toString() ?: null,
            perPage: (int) $request->integer('per_page', 10),
            productId: $request->string('product_id')->toString() ?: null,
            type: $request->string('type')->toString() ?: null,
        );

        return Inertia::render('StockMovements/Index', [
            'stockMovements' => $movements,
            'filters' => $request->only(['search', 'product_id', 'type']),
        ]);
    }
}
