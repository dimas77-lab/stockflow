<?php

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;

test('products can be created updated deactivated and stocked in with movement history', function () {
    $role = Role::factory()->create(['slug' => 'admin', 'is_super_admin' => true]);
    $user = User::factory()->create(['roles_id' => $role->id]);
    $this->actingAs($user);

    $created = $this->postJson('/api/products', [
        'sku' => 'FEATURE-001',
        'name' => 'Feature Product',
        'category' => 'Accessories',
        'price' => 19.95,
        'stock' => 4,
        'minimum_stock' => 5,
    ])->assertCreated()
        ->assertJsonPath('data.stock', 4);

    $productId = $created->json('data.id');
    $this->assertDatabaseHas('stock_movements', [
        'product_id' => $productId,
        'type' => StockMovementType::In->value,
        'quantity' => 4,
    ]);

    $this->putJson("/api/products/{$productId}", [
        'sku' => 'FEATURE-001',
        'name' => 'Updated Feature Product',
        'category' => 'Accessories',
        'price' => 21.50,
        'minimum_stock' => 5,
    ])->assertOk()
        ->assertJsonPath('data.name', 'Updated Feature Product')
        ->assertJsonPath('data.stock', 4);

    $this->postJson("/api/products/{$productId}/stock-in", [
        'quantity' => 7,
        'reference' => 'PO-123',
    ])->assertCreated();

    $product = Product::query()->findOrFail($productId);
    expect($product->stock)->toBe(11)
        ->and($product->is_low_stock)->toBeFalse();

    $this->getJson('/api/products?low_stock=1')
        ->assertOk()
        ->assertJsonMissing(['sku' => 'FEATURE-001']);

    $this->deleteJson("/api/products/{$productId}")->assertOk();
    expect($product->fresh()->is_active)->toBeFalse();
    expect(StockMovement::query()->where('product_id', $productId)->count())->toBe(2);
});

test('low stock products are returned by the low stock filter', function () {
    $role = Role::factory()->create(['slug' => 'admin', 'is_super_admin' => true]);
    $this->actingAs(User::factory()->create(['roles_id' => $role->id]));
    $product = Product::factory()->create([
        'sku' => 'LOW-STOCK-001',
        'stock' => 2,
        'reserved_stock' => 1,
        'minimum_stock' => 2,
    ]);

    $this->getJson('/api/products?low_stock=1')
        ->assertOk()
        ->assertJsonFragment(['sku' => $product->sku, 'available_stock' => 1]);
});
