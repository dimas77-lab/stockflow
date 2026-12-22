<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExportLog */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status;
        if (is_object($status) && property_exists($status, 'value')) {
            $status = $status->value;
        }

        return [
            'id' => (string) $this->id,
            'order_number' => $this->order_number,
            'user_id' => (string) $this->user_id,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'customer_email' => $this->customer_email,
            'status' => $status,
            'subtotal' => (string) $this->subtotal,
            'grand_total' => (string) $this->grand_total,
            'notes' => $this->notes,
            'confirmed_at' => $this->confirmed_at,
            'fulfilled_at' => $this->fulfilled_at,
            'cancelled_at' => $this->cancelled_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
