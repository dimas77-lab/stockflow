<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    /**
     * @var list<string>
     */
    private const SEARCHABLE = ['sku', 'name'];

    /**
     * @var list<string>
     */
    private const SORTABLE = ['name', 'sku', 'category', 'price', 'stock', 'minimum_stock', 'created_at'];

    public function __construct(
        private readonly StockMovementService $stockMovementService,
    ) {}

    public function baseQuery(): Builder
    {
        return Product::query();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(
        ?string $search = null,
        int $perPage = 10,
        array $filters = [],
        string $sortBy = 'created_at',
        string $sortDir = 'desc',
    ): LengthAwarePaginator {
        $query = $this->baseQuery();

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

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null && $filters['is_active'] !== '') {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool) $filters['is_active']);
        }

        if (! empty($filters['low_stock'])) {
            $query->whereColumn(DB::raw('(stock - reserved_stock)'), '<=', 'minimum_stock');
        }

        $sortBy = in_array($sortBy, self::SORTABLE, true) ? $sortBy : 'created_at';
        $sortDir = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, ?UploadedFile $image = null, ?string $actorUserId = null): Product
    {
        return DB::transaction(function () use ($data, $image, $actorUserId): Product {
            $initialStock = max(0, (int) ($data['stock'] ?? 0));

            $product = new Product();
            $product->fill([
                'sku' => $data['sku'],
                'name' => $data['name'],
                'category' => $data['category'],
                'price' => $data['price'],
                'stock' => 0,
                'reserved_stock' => 0,
                'minimum_stock' => max(0, (int) ($data['minimum_stock'] ?? 0)),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            if ($image) {
                $product->image_path = $image->store('products', 'public');
            }

            $product->save();

            if ($initialStock > 0) {
                // Record initial stock via movement service (locks row & creates movement).
                $this->stockMovementService->recordIncomingStock(
                    (string) $product->id,
                    $initialStock,
                    'initial-stock',
                    'Initial stock on product creation',
                    $actorUserId,
                );
                $product->refresh();
            }

            return $product;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data, ?UploadedFile $image = null): Product
    {
        $payload = [
            'sku' => $data['sku'] ?? $product->sku,
            'name' => $data['name'] ?? $product->name,
            'category' => $data['category'] ?? $product->category,
            'price' => $data['price'] ?? $product->price,
            'minimum_stock' => array_key_exists('minimum_stock', $data) ? max(0, (int) $data['minimum_stock']) : $product->minimum_stock,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $product->is_active,
        ];

        if ($image) {
            $oldPath = $product->image_path;
            $payload['image_path'] = $image->store('products', 'public');
            if ($oldPath) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $product->fill($payload);
        $product->save();

        return $product->fresh() ?? $product;
    }

    public function deactivate(Product $product): Product
    {
        $product->forceFill(['is_active' => false])->save();

        return $product->fresh() ?? $product;
    }
}