<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * @var array<string, array<string>>
     */
    private static array $dentalProducts = [
        'Composites' => [
            '3M Filtek Supreme Ultra',
            '3M Filtek Z250',
            'ACTIVA Presto Universal',
            'Kerr Harmonize',
            'Dentsply Ceram.X',
        ],
        'Cements' => [
            '3M RelyX Luting',
            'Automix Cement Netrl',
            'Kerr Maxcem Elite',
            'GC FujiCEM 2',
            'Ivoclar Variolink',
        ],
        'Impression Materials' => [
            '3M Impregum Penta',
            'Dentsply Aquasil Ultra',
            'Kerr Take 1 Advanced',
            'GC Examix NDS',
            'Zhermack Elite HD+',
        ],
        'Gauze & Cotton' => [
            'Dental City 2x2 4-ply Non-Woven Gauze',
            'Non-Woven Gauzes Non-Sterile 4-Ply',
            'Cotton Rolls Medium',
            'Cotton Pellets Size 2',
            'Gauze Sponges 4x4',
        ],
        'Syringes' => [
            'Tetric EvoCeram Syringe A2',
            'Tetric EvoCeram Syringe A3',
            'Filtek Supreme Syringe B1',
            'Harmonize Syringe A1',
            'Estelite Sigma Quick Syringe',
        ],
        'Burs & Diamonds' => [
            'Meisinger Diamonds 863G-012-FG Coarse',
            'SS White Carbide Burs FG 330',
            'Komet Diamond FG 8379',
            'Midwest Once Sterile Carbide',
            'NTI Diamond FG Round',
        ],
        'Bonding Agents' => [
            '3M Scotchbond Universal',
            'Kerr OptiBond Solo Plus',
            'Ivoclar Adhese Universal',
            'Dentsply Prime&Bond Active',
            'Kuraray Clearfil SE Bond',
        ],
        'Anesthetics' => [
            'Septodont Articaine 4%',
            'Lidocaine 2% with Epi',
            'Mepivacaine 3% Plain',
            'Prilocaine 4% with Epi',
            'Bupivacaine 0.5% with Epi',
        ],
    ];

    /**
     * @var array<string>
     */
    private static array $brands = [
        '3M', 'Kerr', 'Dentsply', 'Ivoclar', 'GC', 'Kuraray',
        'Septodont', 'Dental City', 'Meisinger', 'SS White',
        'Zhermack', 'Ultradent', 'Coltene', 'VOCO', 'Shofu',
    ];

    /**
     * @var array<string>
     */
    private static array $units = [
        '1/Pk', '2/Pk', '3/Pk', '5/Pk', '10/Pk', '50/Box',
        '100/Box', '200/Box', '5000/Case', '1 Syringe', '4g Syringe',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = fake()->randomElement(array_keys(self::$dentalProducts));
        $productName = fake()->randomElement(self::$dentalProducts[$category]);

        return [
            'sku' => strtoupper(fake()->unique()->bothify('???-######')),
            'name' => $productName,
            'description' => fake()->sentence(10),
            'brand' => fake()->randomElement(self::$brands),
            'category' => $category,
            'unit' => fake()->randomElement(self::$units),
        ];
    }

    public function composite(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'Composites',
            'name' => fake()->randomElement(self::$dentalProducts['Composites']),
        ]);
    }

    public function cement(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'Cements',
            'name' => fake()->randomElement(self::$dentalProducts['Cements']),
        ]);
    }

    public function gauze(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'Gauze & Cotton',
            'name' => fake()->randomElement(self::$dentalProducts['Gauze & Cotton']),
        ]);
    }
}
