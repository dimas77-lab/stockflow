<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StockMovementService
{
    /**
     * @var list<string>
     */
    private const SEARCHABLE = ['type', 'reference', 'notes'];

    public function baseQuery(): Builder
    {
        return StockMovement::query()
            ->with(['product', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function paginate(
        ?string $search = null,
        int $perPage = 10,
        ?string $productId = null,
        ?string $type = null,
    ): LengthAwarePaginator {
        $query = $this->baseQuery();

        if ($productId) {
            $query->where('product_id', $productId);
        }

        if ($type) {
            $query->where('type', $type);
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

                // Allow searching by related product name/SKU without N+1.
                $q->orWhereHas('product', function (Builder $p) use ($keyword, $isExact): void {
                    foreach (['name', 'sku'] as $column) {
                        if ($isExact) {
                            $p->orWhere($column, '=', $keyword);
                        } else {
                            $p->orWhere($column, 'like', "%{$keyword}%");
                        }
                    }
                });
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Record a movement for an already-locked product row. Caller owns the transaction/lock.
     */
    public function recordMovement(
        Product $product,
        StockMovementType $type,
        int $quantity,
        int $stockBefore,
        int $stockAfter,
        int $reservedBefore,
        int $reservedAfter,
        ?string $reference = null,
        ?string $notes = null,
        ?string $userId = null,
    ): StockMovement {
        return StockMovement::query()->create([
            'product_id' => $product->id,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'reserved_before' => $reservedBefore,
            'reserved_after' => $reservedAfter,
            'reference' => $reference,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    public function recordIncomingStock(
        string $productId,
        int $quantity,
        ?string $reference = null,
        ?string $notes = null,
        ?string $userId = null,
    ): StockMovement {
        if ($quantity <= 0) {
            throw new \DomainException('Quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($productId, $quantity, $reference, $notes, $userId): StockMovement {
            $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();

            $stockBefore = (int) $product->stock;
            $reservedBefore = (int) $product->reserved_stock;
            $stockAfter = $stockBefore + $quantity;

            $product->forceFill(['stock' => $stockAfter])->save();

            return $this->recordMovement(
                $product,
                StockMovementType::In,
                $quantity,
                $stockBefore,
                $stockAfter,
                $reservedBefore,
                $reservedBefore,
                $reference,
                $notes,
                $userId,
            );
        });
    }
}