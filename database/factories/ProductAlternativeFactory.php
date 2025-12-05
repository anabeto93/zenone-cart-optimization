<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductAlternative;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProductAlternative>
 */
class ProductAlternativeFactory extends Factory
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
            'alternative_product_id' => Product::factory(),
            'match_type' => fake()->randomElement([
                ProductAlternative::MATCH_TYPE_SAME_BRAND,
                ProductAlternative::MATCH_TYPE_SIMILAR_ITEM,
            ]),
            'similarity_score' => fake()->randomFloat(2, 0.70, 1.00),
        ];
    }

    public function sameBrand(): static
    {
        return $this->state(fn (array $attributes) => [
            'match_type' => ProductAlternative::MATCH_TYPE_SAME_BRAND,
            'similarity_score' => fake()->randomFloat(2, 0.90, 1.00),
        ]);
    }

    public function similarItem(): static
    {
        return $this->state(fn (array $attributes) => [
            'match_type' => ProductAlternative::MATCH_TYPE_SIMILAR_ITEM,
            'similarity_score' => fake()->randomFloat(2, 0.70, 0.89),
        ]);
    }
}
