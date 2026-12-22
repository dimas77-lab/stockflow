<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /**
     * @var list<string>
     */
    private const SEARCHABLE = ['order_number', 'customer_name', 'customer_email', 'customer_phone'];

    public function __construct(
        private readonly StockMovementService $stockMovementService,
    ) {}

    public function baseQuery(): Builder
    {
        return Order::query()->with(['user', 'items.product'])->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(
        ?string $search = null,
        int $perPage = 10,
        array $filters = [],
        ?string $actorUserId = null,
        bool $onlyOwn = false,
    ): LengthAwarePaginator {
        $query = $this->baseQuery();

        if ($onlyOwn && $actorUserId) {
            $query->where('user_id', $actorUserId);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if ($search !== null && trim($search) !== '') {
            $isExact = str_starts_with($search, '===');
            $keyword = trim($isExact ? substr($search, 3) : $search);

            $query->where(function (Builder $q) use ($keyword, $isExact): void {
                foreach (self::SEARCHABLE as $column) {
                    if ($isExact) {
                        $q->orWhere($column, '=', $keyword);
                    } else {
                        $q->orWhere($column, 'like', "%{$keyword}%");
                    }
                }
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{product_id:string,quantity:int|string}>  $items
     */
    public function createDraft(array $data, array $items, string $actorUserId): Order
    {
        $this->assertHasItems($items);

        return DB::transaction(function () use ($data, $items, $actorUserId): Order {
            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $actorUserId,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'customer_email' => $data['customer_email'] ?? null,
                'status' => OrderStatus::Draft,
                'subtotal' => 0,
                'grand_total' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            $totals = $this->syncItems($order, $items);
            $order->forceFill($totals)->save();

            return $order->fresh(['user', 'items.product']) ?? $order;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{product_id:string,quantity:int|string}>  $items
     */
    public function updateDraft(Order $order, array $data, array $items): Order
    {
        $this->assertDraft($order);
        $this->assertHasItems($items);

        return DB::transaction(function () use ($order, $data, $items): Order {
            $order->fill([
                'customer_name' => $data['customer_name'] ?? $order->customer_name,
                'customer_phone' => array_key_exists('customer_phone', $data) ? $data['customer_phone'] : $order->customer_phone,
                'customer_email' => array_key_exists('customer_email', $data) ? $data['customer_email'] : $order->customer_email,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $order->notes,
            ]);
            $order->save();

            $totals = $this->syncItems($order, $items);
            $order->forceFill($totals)->save();

            return $order->fresh(['user', 'items.product']) ?? $order;
        });
    }

    public function confirm(Order $order, ?string $actorUserId = null): Order
    {
        return DB::transaction(function () use ($order, $actorUserId): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->assertDraft($lockedOrder);

            $items = $lockedOrder->items()->get();
            $this->assertHasItems($items->all());

            $productIds = $items->pluck('product_id')->map(static fn ($id): string => (string) $id)->unique()->sort()->values()->all();
            $products = Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($items as $item) {
                $product = $products->get((string) $item->product_id);
                if (! $product || ! $product->is_active) {
                    throw new \DomainException('One or more products are unavailable.');
                }

                $available = (int) $product->stock - (int) $product->reserved_stock;
                $qty = (int) $item->quantity;
                if ($available < $qty) {
                    throw new \DomainException("Insufficient stock for {$product->sku} ({$product->name}).");
                }
            }

            foreach ($items as $item) {
                /** @var Product $product */
                $product = $products->get((string) $item->product_id);
                $qty = (int) $item->quantity;

                $stockBefore = (int) $product->stock;
                $reservedBefore = (int) $product->reserved_stock;
                $reservedAfter = $reservedBefore + $qty;

                $product->forceFill(['reserved_stock' => $reservedAfter])->save();

                $this->stockMovementService->recordMovement(
                    $product,
                    StockMovementType::Reserve,
                    $qty,
                    $stockBefore,
                    $stockBefore,
                    $reservedBefore,
                    $reservedAfter,
                    $lockedOrder->order_number,
                    'Reserved on order confirmation',
                    $actorUserId,
                );

                $products->put((string) $product->id, $product->fresh() ?? $product);
            }

            $lockedOrder->forceFill([
                'status' => OrderStatus::Confirmed,
                'confirmed_at' => now(),
            ])->save();

            return $lockedOrder->fresh(['user', 'items.product']) ?? $lockedOrder;
        });
    }

    public function fulfil(Order $order, ?string $actorUserId = null): Order
    {
        return DB::transaction(function () use ($order, $actorUserId): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Confirmed) {
                throw new \DomainException('Only confirmed orders can be fulfilled.');
            }

            $items = $lockedOrder->items()->get();
            $this->assertHasItems($items->all());

            $productIds = $items->pluck('product_id')->map(static fn ($id): string => (string) $id)->unique()->sort()->values()->all();
            $products = Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($items as $item) {
                /** @var Product $product */
                $product = $products->get((string) $item->product_id);
                if (! $product) {
                    throw new \DomainException('One or more products are unavailable.');
                }

                $qty = (int) $item->quantity;
                $stockBefore = (int) $product->stock;
                $reservedBefore = (int) $product->reserved_stock;

                if ($reservedBefore < $qty || $stockBefore < $qty) {
                    throw new \DomainException("Invalid stock state for {$product->sku} ({$product->name}).");
                }

                $stockAfter = $stockBefore - $qty;
                $reservedAfter = $reservedBefore - $qty;

                $product->forceFill([
                    'stock' => $stockAfter,
                    'reserved_stock' => $reservedAfter,
                ])->save();

                $this->stockMovementService->recordMovement(
                    $product,
                    StockMovementType::Fulfil,
                    $qty,
                    $stockBefore,
                    $stockAfter,
                    $reservedBefore,
                    $reservedAfter,
                    $lockedOrder->order_number,
                    'Fulfilled order',
                    $actorUserId,
                );

                $products->put((string) $product->id, $product->fresh() ?? $product);
            }

            $lockedOrder->forceFill([
                'status' => OrderStatus::Fulfilled,
                'fulfilled_at' => now(),
            ])->save();

            return $lockedOrder->fresh(['user', 'items.product']) ?? $lockedOrder;
        });
    }

    public function cancel(Order $order, ?string $actorUserId = null): Order
    {
        return DB::transaction(function () use ($order, $actorUserId): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedOrder->status, [OrderStatus::Draft, OrderStatus::Confirmed], true)) {
                throw new \DomainException('Only draft or confirmed orders can be cancelled.');
            }

            if ($lockedOrder->status === OrderStatus::Confirmed) {
                $items = $lockedOrder->items()->get();
                $productIds = $items->pluck('product_id')->map(static fn ($id): string => (string) $id)->unique()->sort()->values()->all();
                $products = Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                foreach ($items as $item) {
                    /** @var Product $product */
                    $product = $products->get((string) $item->product_id);
                    if (! $product) {
                        continue;
                    }

                    $qty = (int) $item->quantity;
                    $stockBefore = (int) $product->stock;
                    $reservedBefore = (int) $product->reserved_stock;
                    $reservedAfter = max(0, $reservedBefore - $qty);

                    $product->forceFill(['reserved_stock' => $reservedAfter])->save();

                    $this->stockMovementService->recordMovement(
                        $product,
                        StockMovementType::Release,
                        $qty,
                        $stockBefore,
                        $stockBefore,
                        $reservedBefore,
                        $reservedAfter,
                        $lockedOrder->order_number,
                        'Released on order cancellation',
                        $actorUserId,
                    );

                    $products->put((string) $product->id, $product->fresh() ?? $product);
                }
            }

            $lockedOrder->forceFill([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ])->save();

            return $lockedOrder->fresh(['user', 'items.product']) ?? $lockedOrder;
        });
    }

    /**
     * @param  list<array{product_id:string,quantity:int|string}|OrderItem>  $items
     * @return array{subtotal:string,grand_total:string}
     */
    private function syncItems(Order $order, array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            $productId = (string) ($item['product_id'] ?? $item->product_id ?? '');
            $quantity = (int) ($item['quantity'] ?? $item->quantity ?? 0);
            if ($productId === '' || $quantity <= 0) {
                throw new \DomainException('Each order item must have a valid product and quantity.');
            }
            $normalized[$productId] = ($normalized[$productId] ?? 0) + $quantity;
        }

        $products = Product::query()
            ->whereIn('id', array_keys($normalized))
            ->get()
            ->keyBy('id');

        if ($products->count() !== count($normalized)) {
            throw new \DomainException('One or more products are invalid.');
        }

        $order->items()->delete();

        $subtotal = 0.0;
        foreach ($normalized as $productId => $quantity) {
            /** @var Product $product */
            $product = $products->get($productId);

            if (! $product->is_active) {
                throw new \DomainException("Product {$product->sku} is inactive.");
            }

            $unitPrice = (float) $product->price;
            $lineSubtotal = $unitPrice * $quantity;
            $subtotal += $lineSubtotal;

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_sku_snapshot' => $product->sku,
                'product_name_snapshot' => $product->name,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'subtotal' => $lineSubtotal,
            ]);
        }

        return [
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'grand_total' => number_format($subtotal, 2, '.', ''), // no tax/discount yet
        ];
    }

    /**
     * @param  array<mixed>  $items
     */
    private function assertHasItems(array $items): void
    {
        if (count($items) < 1) {
            throw new \DomainException('Order must have at least one item.');
        }
    }

    private function assertDraft(Order $order): void
    {
        if ($order->status !== OrderStatus::Draft) {
            throw new \DomainException('Only draft orders can be modified.');
        }
    }

    private function generateOrderNumber(): string
    {
        return 'SO-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
    }
}
