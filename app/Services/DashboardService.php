<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\ExportLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $today = Carbon::today();

        $todaySales = (float) Order::query()
            ->where('status', OrderStatus::Fulfilled->value)
            ->whereDate('fulfilled_at', $today)
            ->sum('grand_total');

        $ordersByStatus = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(static fn ($v): int => (int) $v)
            ->all();

        // Ensure all statuses are present.
        $statusCounts = [];
        foreach (OrderStatus::cases() as $status) {
            $statusCounts[$status->value] = (int) ($ordersByStatus[$status->value] ?? 0);
        }

        $lowStockProducts = Product::query()
            ->where('is_active', true)
            ->whereColumn(DB::raw('(stock - reserved_stock)'), '<=', 'minimum_stock')
            ->orderByRaw('(stock - reserved_stock) asc')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'sku', 'name', 'category', 'stock', 'reserved_stock', 'minimum_stock'])
            ->map(fn (Product $p): array => [
                'id' => (string) $p->id,
                'sku' => $p->sku,
                'name' => $p->name,
                'available_stock' => $p->available_stock,
                'minimum_stock' => (int) $p->minimum_stock,
            ])
            ->values()
            ->all();

        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $topProducts = OrderItem::query()
            ->select([
                'order_items.product_id',
                'order_items.product_sku_snapshot as sku',
                'order_items.product_name_snapshot as name',
                DB::raw('SUM(order_items.quantity) as total_sold'),
                DB::raw('SUM(order_items.subtotal) as total_sales'),
            ])
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Fulfilled->value)
            ->whereBetween('orders.fulfilled_at', [$monthStart, $monthEnd])
            ->groupBy('order_items.product_id', 'order_items.product_sku_snapshot', 'order_items.product_name_snapshot')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'product_id' => (string) $row->product_id,
                'sku' => (string) $row->sku,
                'name' => (string) $row->name,
                'total_sold' => (int) $row->total_sold,
            ])
            ->values()
            ->all();

        $recentExports = ExportLog::query()
            ->latest()
            ->limit(10)
            ->get(['id', 'format', 'status', 'file_path', 'created_at', 'updated_at'])
            ->map(fn (ExportLog $log): array => [
                'id' => (string) $log->id,
                'type' => 'orders',
                'format' => (string) $log->format,
                'status' => (string) $log->status,
                'file_path' => $log->file_path,
                'created_at' => $log->created_at?->toISOString(),
                'completed_at' => $log->status === 'completed' ? $log->updated_at?->toISOString() : null,
            ])
            ->values()
            ->all();

        return [
            'today_sales' => $todaySales,
            'total_orders' => (int) Order::query()->count(),
            'orders_by_status' => $statusCounts,
            'low_stock_products' => $lowStockProducts,
            'top_products_this_month' => $topProducts,
            'recent_exports' => $recentExports,
        ];
    }
}
