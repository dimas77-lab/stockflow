<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'SO-'.now()->format('YmdHis').'-'.strtoupper(Str::random(6)),
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->optional()->phoneNumber(),
            'customer_email' => fake()->optional()->safeEmail(),
            'status' => OrderStatus::Draft,
            'subtotal' => 0,
            'grand_total' => 0,
            'notes' => fake()->optional()->sentence(),
            'confirmed_at' => null,
            'fulfilled_at' => null,
            'cancelled_at' => null,
        ];
    }
}
