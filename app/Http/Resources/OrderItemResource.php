<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExportLog */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'order_id' => (string) $this->order_id,
            'product_id' => (string) $this->product_id,
            'product_sku_snapshot' => $this->product_sku_snapshot,
            'product_name_snapshot' => $this->product_name_snapshot,
            'unit_price' => (string) $this->unit_price,
            'quantity' => (int) $this->quantity,
            'subtotal' => (string) $this->subtotal,
            'product' => $this->whenLoaded('product', fn () => new ProductResource($this->product)),
        ];
    }
}
