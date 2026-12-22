<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\StockInRequest;
use App\Models\Product;
use App\Services\ProductService;
use App\Services\StockMovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly StockMovementService $stockMovementService,
    ) {}

    public function index(Request $request): Response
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

        return Inertia::render('Products/Index', [
            'products' => $products,
            'filters' => $request->only(['search', 'category', 'low_stock', 'is_active', 'sort_by', 'sort_dir']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Products/Form', [
            'product' => null,
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $this->productService->store(
            $request->validated(),
            $request->file('image'),
            (string) $request->user()->id,
        );

        return redirect()->route('products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Products/Form', [
            'product' => $product,
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->productService->update($product, $request->validated(), $request->file('image'));

        return redirect()->route('products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->productService->deactivate($product);

        return back()->with('success', 'Product deactivated.');
    }

    public function stockIn(StockInRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $this->stockMovementService->recordIncomingStock(
            (string) $product->id,
            (int) $data['quantity'],
            $data['reference'] ?? null,
            $data['notes'] ?? null,
            (string) $request->user()->id,
        );

        return back()->with('success', 'Stock added.');
    }
}
