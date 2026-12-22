<?php

use App\Enums\OrderStatus;
use App\Jobs\ExportOrdersJob;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

test('dashboard reports today sales status totals and low stock', function () {
    $role = Role::factory()->create(['slug' => 'admin', 'is_super_admin' => true]);
    $this->actingAs(User::factory()->create(['roles_id' => $role->id]));
    $product = Product::factory()->create([
        'sku' => 'DASH-LOW-001',
        'stock' => 1,
        'minimum_stock' => 3,
    ]);
    $order = Order::factory()->create([
        'status' => OrderStatus::Fulfilled,
        'subtotal' => 40,
        'grand_total' => 40,
        'fulfilled_at' => now(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_sku_snapshot' => $product->sku,
        'product_name_snapshot' => $product->name,
        'unit_price' => 20,
        'quantity' => 2,
        'subtotal' => 40,
    ]);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('data.today_sales', 40)
        ->assertJsonPath('data.orders_by_status.fulfilled', 1)
        ->assertJsonFragment(['sku' => 'DASH-LOW-001']);
});

test('export requests dispatch a job and notifications can be marked all read', function () {
    Queue::fake();
    $role = Role::factory()->create(['slug' => 'admin', 'is_super_admin' => true]);
    $user = User::factory()->create(['roles_id' => $role->id]);
    $this->actingAs($user);

    $this->postJson('/api/reports/orders/export', ['format' => 'csv'])
        ->assertAccepted();
    Queue::assertPushed(ExportOrdersJob::class);

    $unread = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'feature-test',
        'data' => ['message' => 'Unread'],
    ]);
    $alreadyRead = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'feature-test',
        'data' => ['message' => 'Read'],
        'read_at' => now(),
    ]);

    $this->postJson('/api/notifications/mark-all-read')->assertOk();

    expect($unread->fresh()->read_at)->not->toBeNull()
        ->and($alreadyRead->fresh()->read_at)->not->toBeNull()
        ->and($user->unreadNotifications()->count())->toBe(0);
});
