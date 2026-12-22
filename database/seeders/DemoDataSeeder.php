<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\PermissionUserService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Demo data seeding skipped in production.');

            return;
        }

        $users = [];
        $generatedCredentials = [];
        foreach ([
            'admin' => ['Administrator', 'admin@example.com'],
            'sales' => ['Sales Demo', 'sales@example.com'],
            'warehouse' => ['Warehouse Demo', 'warehouse@example.com'],
        ] as $roleSlug => [$name, $email]) {
            $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
            $user = User::query()->firstOrNew(['email' => $email]);
            $generatePassword = ! $user->exists || Hash::check('password', (string) $user->password);
            $plainPassword = Str::password(32);
            $user->fill([
                'name' => $name,
                'roles_id' => $role->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ]);

            if ($generatePassword) {
                $user->password = Hash::make($plainPassword);
                $generatedCredentials[] = ['email' => $email, 'password' => $plainPassword];
            }

            $user->save();
            $users[$roleSlug] = $user;
            app(PermissionUserService::class)->sync((string) $users[$roleSlug]->id);
        }

        if ($generatedCredentials !== [] && $this->command) {
            $this->command->warn('Save these one-time demo credentials; passwords will not be displayed again.');
            $this->command->table(['Login email', 'Generated password'], $generatedCredentials);
        }

        $products = [];
        foreach ([
            ['sku' => 'DEMO-CHAIR', 'name' => 'Ergonomic Chair', 'category' => 'Furniture', 'price' => 129.90, 'stock' => 24, 'minimum_stock' => 5],
            ['sku' => 'DEMO-MOUSE', 'name' => 'Wireless Mouse', 'category' => 'Accessories', 'price' => 24.50, 'stock' => 3, 'minimum_stock' => 8],
            ['sku' => 'DEMO-KEYBOARD', 'name' => 'Mechanical Keyboard', 'category' => 'Accessories', 'price' => 79.00, 'stock' => 12, 'minimum_stock' => 4],
        ] as $attributes) {
            $products[$attributes['sku']] = Product::query()->updateOrCreate(
                ['sku' => $attributes['sku']],
                [...$attributes, 'reserved_stock' => 0, 'is_active' => true],
            );

            StockMovement::query()->firstOrCreate(
                ['reference' => 'seed-initial-'.$attributes['sku']],
                [
                    'product_id' => $products[$attributes['sku']]->id,
                    'user_id' => $users['warehouse']->id,
                    'type' => StockMovementType::In,
                    'quantity' => $attributes['stock'],
                    'stock_before' => 0,
                    'stock_after' => $attributes['stock'],
                    'reserved_before' => 0,
                    'reserved_after' => 0,
                    'notes' => 'Demo opening stock',
                    'created_at' => now(),
                ],
            );
        }

        foreach ([
            ['order_number' => 'DEMO-SO-DRAFT', 'status' => OrderStatus::Draft],
            ['order_number' => 'DEMO-SO-CONFIRMED', 'status' => OrderStatus::Confirmed],
            ['order_number' => 'DEMO-SO-FULFILLED', 'status' => OrderStatus::Fulfilled],
            ['order_number' => 'DEMO-SO-CANCELLED', 'status' => OrderStatus::Cancelled],
        ] as $index => $attributes) {
            $status = $attributes['status'];
            $order = Order::query()->updateOrCreate(
                ['order_number' => $attributes['order_number']],
                [
                    'user_id' => $users['sales']->id,
                    'customer_name' => 'Demo Customer '.($index + 1),
                    'customer_phone' => null,
                    'customer_email' => null,
                    'status' => $status,
                    'subtotal' => 129.90,
                    'grand_total' => 129.90,
                    'notes' => 'Seeded example order',
                    'confirmed_at' => $status !== OrderStatus::Draft ? now() : null,
                    'fulfilled_at' => $status === OrderStatus::Fulfilled ? now() : null,
                    'cancelled_at' => $status === OrderStatus::Cancelled ? now() : null,
                ],
            );

            OrderItem::query()->firstOrCreate(
                ['order_id' => $order->id, 'product_id' => $products['DEMO-CHAIR']->id],
                [
                    'product_sku_snapshot' => 'DEMO-CHAIR',
                    'product_name_snapshot' => 'Ergonomic Chair',
                    'unit_price' => 129.90,
                    'quantity' => 1,
                    'subtotal' => 129.90,
                ],
            );
        }
    }
}
