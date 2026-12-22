<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->bothify('SKU-####??'),
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement(['Electronics', 'Office', 'Accessories']),
            'price' => fake()->randomFloat(2, 1, 10000),
            'stock' => fake()->numberBetween(0, 100),
            'reserved_stock' => 0,
            'minimum_stock' => fake()->numberBetween(0, 20),
            'image_path' => null,
            'is_active' => true,
        ];
    }
}
