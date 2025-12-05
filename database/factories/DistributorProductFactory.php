<?php

namespace Database\Factories;

use App\Models\Distributor;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DistributorProduct>
 */
class DistributorProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'distributor_id' => Distributor::factory(),
            'product_id' => Product::factory(),
            'price' => fake()->randomFloat(2, 15, 350),
            'stock_quantity' => fake()->numberBetween(0, 500),
            'stock_status' => fake()->randomElement(['in_stock', 'in_stock', 'in_stock', 'low_stock', 'backordered']),
            'delivery_days' => fake()->numberBetween(1, 10),
            'shipping_cost' => fake()->randomElement([0, 0, 0, 4.99, 9.99, 14.99]),
            'is_available' => true,
        ];
    }

    public function inStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_status' => 'in_stock',
            'stock_quantity' => fake()->numberBetween(50, 500),
        ]);
    }

    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_status' => 'low_stock',
            'stock_quantity' => fake()->numberBetween(1, 10),
        ]);
    }

    public function backordered(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_status' => 'backordered',
            'stock_quantity' => 0,
            'delivery_days' => fake()->numberBetween(7, 21),
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_status' => 'out_of_stock',
            'stock_quantity' => 0,
            'is_available' => false,
        ]);
    }

    public function freeShipping(): static
    {
        return $this->state(fn (array $attributes) => [
            'shipping_cost' => 0,
        ]);
    }

    public function fastDelivery(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_days' => fake()->numberBetween(1, 3),
        ]);
    }

    public function slowDelivery(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_days' => fake()->numberBetween(7, 14),
        ]);
    }
}
