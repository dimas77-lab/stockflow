<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExportLog */
class StockMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = $this->type;
        if (is_object($type) && property_exists($type, 'value')) {
            $type = $type->value;
        }

        return [
            'id' => (string) $this->id,
            'product_id' => (string) $this->product_id,
            'user_id' => $this->user_id,
            'type' => $type,
            'quantity' => (int) $this->quantity,
            'stock_before' => (int) $this->stock_before,
            'stock_after' => (int) $this->stock_after,
            'reserved_before' => (int) $this->reserved_before,
            'reserved_after' => (int) $this->reserved_after,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'product' => $this->whenLoaded('product', fn () => new ProductResource($this->product)),
            'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
        ];
    }
}
