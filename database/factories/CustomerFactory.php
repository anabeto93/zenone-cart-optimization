<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @var array<string>
     */
    private static array $practiceNames = [
        'Smile Dental Care',
        'Family Dentistry',
        'Downtown Dental',
        'Premier Dental Group',
        'Bright Smiles Clinic',
        'Gentle Care Dental',
        'Advanced Dental Arts',
        'Comfort Dental',
        'Elite Dental Practice',
        'Modern Dentistry',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'practice_name' => fake()->randomElement(self::$practiceNames),
            'phone' => fake()->phoneNumber(),
            'shipping_address' => fake()->streetAddress(),
            'shipping_city' => fake()->city(),
            'shipping_state' => fake()->stateAbbr(),
            'shipping_zip' => fake()->postcode(),
        ];
    }
}
