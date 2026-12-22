<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Services\OrderService;
use Illuminate\Support\Facades\Notification;

test('crossing the low stock threshold notifies active admins and warehouse users', function () {
    Notification::fake();

    $adminRole = Role::factory()->create(['slug' => 'admin', 'is_super_admin' => true]);
    $warehouseRole = Role::factory()->create(['slug' => 'warehouse']);
    $salesRole = Role::factory()->create(['slug' => 'sales']);
    $admin = User::factory()->create(['roles_id' => $adminRole->id]);
    $warehouse = User::factory()->create(['roles_id' => $warehouseRole->id]);
    $sales = User::factory()->create(['roles_id' => $salesRole->id]);
    $product = Product::factory()->create([
        'stock' => 10,
        'reserved_stock' => 0,
        'minimum_stock' => 5,
    ]);
    $order = Order::factory()->create([
        'user_id' => $sales->id,
        'status' => OrderStatus::Draft,
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 5,
    ]);

    app(OrderService::class)->confirm($order, (string) $sales->id);

    Notification::assertSentTo(
        $admin,
        LowStockNotification::class,
        fn (LowStockNotification $notification, array $channels): bool => $channels === ['database', 'broadcast']
            && $notification->availableStock === 5
            && $notification->minimumStock === 5,
    );
    Notification::assertSentTo($warehouse, LowStockNotification::class);
    Notification::assertNotSentTo($sales, LowStockNotification::class);
});

test('a product already below minimum does not emit a duplicate threshold alert', function () {
    Notification::fake();

    $adminRole = Role::factory()->create(['slug' => 'admin', 'is_super_admin' => true]);
    $salesRole = Role::factory()->create(['slug' => 'sales']);
    $admin = User::factory()->create(['roles_id' => $adminRole->id]);
    $sales = User::factory()->create(['roles_id' => $salesRole->id]);
    $product = Product::factory()->create([
        'stock' => 4,
        'reserved_stock' => 0,
        'minimum_stock' => 5,
    ]);
    $order = Order::factory()->create([
        'user_id' => $sales->id,
        'status' => OrderStatus::Draft,
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    app(OrderService::class)->confirm($order, (string) $sales->id);

    Notification::assertNotSentTo($admin, LowStockNotification::class);
});
