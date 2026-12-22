<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $productId,
        public readonly string $sku,
        public readonly string $productName,
        public readonly int $availableStock,
        public readonly int $minimumStock,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Low stock: '.$this->productName,
            'message' => "{$this->sku} has {$this->availableStock} available; minimum is {$this->minimumStock}.",
            'product_id' => $this->productId,
            'sku' => $this->sku,
            'product_name' => $this->productName,
            'available_stock' => $this->availableStock,
            'minimum_stock' => $this->minimumStock,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
