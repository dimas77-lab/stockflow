<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = is_array($this->resource) ? $this->resource : (array) $this->resource;

        return [
            'today_sales' => $data['today_sales'] ?? 0,
            'orders_by_status' => $data['orders_by_status'] ?? [],
            'low_stock_products' => ProductResource::collection(collect($data['low_stock_products'] ?? [])),
            'top_products_month' => $data['top_products_month'] ?? [],
        ];
    }
}