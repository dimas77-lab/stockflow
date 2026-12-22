<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExportLog */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->category,
            'price' => (string) $this->price,
            'stock' => (int) $this->stock,
            'reserved_stock' => (int) $this->reserved_stock,
            'available_stock' => (int) $this->available_stock,
            'minimum_stock' => (int) $this->minimum_stock,
            'is_low_stock' => (bool) $this->is_low_stock,
            'image_path' => $this->image_path,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
