<?php

namespace Database\Factories;

use App\Models\Cart;
use App\Models\DistributorProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CartItem>
 */
class CartItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $distributorProduct = DistributorProduct::factory()->create();

        return [
            'cart_id' => Cart::factory(),
            'distributor_product_id' => $distributorProduct->id,
            'quantity' => fake()->numberBetween(1, 10),
            'unit_price' => $distributorProduct->price,
            'notes' => fake()->optional(0.2)->sentence(),
        ];
    }
}
