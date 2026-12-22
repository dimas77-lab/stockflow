<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): JsonResponse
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

        return OrderResource::collection($orders)->response();
    }

    public function store(OrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $order = $this->orderService->createDraft($data, $data['items'], (string) $request->user()->id);

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['user', 'items.product']);

        return (new OrderResource($order))->response();
    }

    public function update(OrderRequest $request, Order $order): JsonResponse
    {
        $data = $request->validated();
        $order = $this->orderService->updateDraft($order, $data, $data['items']);

        return (new OrderResource($order))->response();
    }

    public function confirm(Request $request, Order $order): JsonResponse
    {
        try {
            $order = $this->orderService->confirm($order, (string) $request->user()->id);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new OrderResource($order))->response();
    }

    public function fulfil(Request $request, Order $order): JsonResponse
    {
        try {
            $order = $this->orderService->fulfil($order, (string) $request->user()->id);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new OrderResource($order))->response();
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        try {
            $order = $this->orderService->cancel($order, (string) $request->user()->id);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new OrderResource($order))->response();
    }
}
