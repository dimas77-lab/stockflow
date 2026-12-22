<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PermissionAccess;
use App\Models\PermissionUser;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;

test('order totals and item snapshots are calculated on the server through the status flow', function () {
    $role = Role::factory()->create(['slug' => 'admin', 'is_super_admin' => true]);
    $this->actingAs(User::factory()->create(['roles_id' => $role->id]));
    $product = Product::factory()->create([
        'sku' => 'ORDER-001',
        'name' => 'Original Name',
        'price' => 17.50,
        'stock' => 10,
    ]);

    $response = $this->postJson('/api/orders', [
        'customer_name' => 'Order Customer',
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
    ])->assertCreated()
        ->assertJsonPath('data.subtotal', '35.00')
        ->assertJsonPath('data.grand_total', '35.00');

    $orderId = $response->json('data.id');
    $item = Order::query()->findOrFail($orderId)->items()->firstOrFail();
    expect($item->unit_price)->toBe('17.50')
        ->and($item->product_name_snapshot)->toBe('Original Name');

    $product->update(['name' => 'Changed Name', 'price' => 99.00]);

    $this->postJson("/api/orders/{$orderId}/confirm")->assertOk()
        ->assertJsonPath('data.status', OrderStatus::Confirmed->value);
    expect($product->fresh()->reserved_stock)->toBe(2);

    $this->postJson("/api/orders/{$orderId}/fulfil")->assertOk()
        ->assertJsonPath('data.status', OrderStatus::Fulfilled->value);

    expect($product->fresh()->stock)->toBe(8)
        ->and($product->fresh()->reserved_stock)->toBe(0)
        ->and($item->fresh()->unit_price)->toBe('17.50')
        ->and($item->fresh()->product_name_snapshot)->toBe('Original Name');
});

test('competing confirmations cannot reserve more stock than is available', function () {
    $role = Role::factory()->create(['slug' => 'admin', 'is_super_admin' => true]);
    $this->actingAs(User::factory()->create(['roles_id' => $role->id]));
    $product = Product::factory()->create(['stock' => 5, 'reserved_stock' => 0]);

    $makeOrder = fn (): string => (string) $this->postJson('/api/orders', [
        'customer_name' => 'Competing Customer',
        'items' => [['product_id' => $product->id, 'quantity' => 4]],
    ])->assertCreated()->json('data.id');

    $firstOrderId = $makeOrder();
    $secondOrderId = $makeOrder();

    $this->postJson("/api/orders/{$firstOrderId}/confirm")->assertOk();
    $this->postJson("/api/orders/{$secondOrderId}/confirm")->assertUnprocessable();

    $product->refresh();
    expect($product->available_stock)->toBe(1)
        ->and($product->reserved_stock)->toBe(4)
        ->and(Order::query()->findOrFail($secondOrderId)->status)->toBe(OrderStatus::Draft);
});

test('sales users only see their own orders when permitted to list orders', function () {
    $role = Role::factory()->create(['slug' => 'sales']);
    $salesUser = User::factory()->create(['roles_id' => $role->id]);
    $access = PermissionAccess::factory()->create([
        'permission_access_full_route_name' => 'orders.index',
    ]);
    PermissionUser::query()->create([
        'users_id' => $salesUser->id,
        'permission_accesses_id' => $access->id,
    ]);
    $ownOrder = Order::factory()->create(['user_id' => $salesUser->id]);
    $otherOrder = Order::factory()->create();

    $this->actingAs($salesUser)
        ->getJson('/api/orders')
        ->assertOk()
        ->assertJsonFragment(['order_number' => $ownOrder->order_number])
        ->assertJsonMissing(['order_number' => $otherOrder->order_number]);
});
