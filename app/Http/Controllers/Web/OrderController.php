<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly ProductService $productService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSales = $user->role?->slug === 'sales' && ! ($user->role?->is_super_admin ?? false);

        $orders = $this->orderService->paginate(
            search: $request->string('search')->toString() ?: null,
            perPage: (int) $request->integer('per_page', 10),
            filters: [
                'status' => $request->string('status')->toString() ?: null,
                'date_from' => $request->string('date_from')->toString() ?: null,
                'date_to' => $request->string('date_to')->toString() ?: null,
            ],
            actorUserId: (string) $user->id,
            onlyOwn: $isSales,
        );

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'filters' => $request->only(['search', 'status', 'date_from', 'date_to']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Orders/Form', [
            'order' => null,
            'products' => $this->productService->baseQuery()->where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'price', 'stock', 'reserved_stock']),
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $order = $this->orderService->createDraft($data, $data['items'], (string) $request->user()->id);

        return redirect()->route('orders.show', $order)->with('success', 'Order created.');
    }

    public function show(Order $order): Response
    {
        $order->load(['user', 'items.product']);

        return Inertia::render('Orders/Show', [
            'order' => $order,
        ]);
    }

    public function edit(Order $order): Response
    {
        $order->load(['items']);

        return Inertia::render('Orders/Form', [
            'order' => $order,
            'products' => $this->productService->baseQuery()->where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'price', 'stock', 'reserved_stock']),
        ]);
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $this->orderService->updateDraft($order, $data, $data['items']);

        return redirect()->route('orders.show', $order)->with('success', 'Order updated.');
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->confirm($order, (string) $request->user()->id);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Order confirmed.');
    }

    public function fulfil(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->fulfil($order, (string) $request->user()->id);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Order fulfilled.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->cancel($order, (string) $request->user()->id);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Order cancelled.');
    }
}
