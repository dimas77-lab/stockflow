<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'user_id' => User::factory(),
            'type' => StockMovementType::In,
            'quantity' => 5,
            'stock_before' => 0,
            'stock_after' => 5,
            'reserved_before' => 0,
            'reserved_after' => 0,
            'reference' => fake()->optional()->bothify('REF-####'),
            'notes' => fake()->optional()->sentence(),
            'created_at' => now(),
        ];
    }
}
