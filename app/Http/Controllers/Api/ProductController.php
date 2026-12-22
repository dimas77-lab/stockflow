<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\StockInRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Services\ProductService;
use App\Services\StockMovementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly StockMovementService $stockMovementService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->paginate(
            search: $request->string('search')->toString() ?: null,
            perPage: (int) $request->integer('per_page', 10),
            filters: [
                'category' => $request->string('category')->toString() ?: null,
                'low_stock' => $request->boolean('low_stock'),
                'is_active' => $request->input('is_active'),
            ],
            sortBy: $request->string('sort_by', 'created_at')->toString(),
            sortDir: $request->string('sort_dir', 'desc')->toString(),
        );

        return ProductResource::collection($products)->response();
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $product = $this->productService->store(
            $request->validated(),
            $request->file('image'),
            (string) $request->user()->id,
        );

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product): JsonResponse
    {
        return (new ProductResource($product))->response();
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $product = $this->productService->update($product, $request->validated(), $request->file('image'));

        return (new ProductResource($product))->response();
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->productService->deactivate($product);

        return response()->json(['message' => 'Product deactivated.']);
    }

    public function stockIn(StockInRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();
        $movement = $this->stockMovementService->recordIncomingStock(
            (string) $product->id,
            (int) $data['quantity'],
            $data['reference'] ?? null,
            $data['notes'] ?? null,
            (string) $request->user()->id,
        );

        return (new StockMovementResource($movement->load(['product', 'user'])))
            ->response()
            ->setStatusCode(201);
    }
}
