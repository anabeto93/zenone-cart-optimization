<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Distributor;
use App\Models\DistributorProduct;
use App\Models\Product;
use App\Models\ProductAlternative;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->seedDistributors();
        $this->seedProducts();
        $this->seedDistributorProducts();
        $this->seedProductAlternatives();
        $this->seedDemoCart();
    }

    private function seedDistributors(): void
    {
        $distributors = [
            ['name' => 'Brident Supply', 'code' => 'BRI'],
            ['name' => 'DC Dental', 'code' => 'DCD'],
            ['name' => 'DDS Dental Supplies', 'code' => 'DDS'],
            ['name' => 'Dental City', 'code' => 'DCY'],
            ['name' => 'Frontier Dental', 'code' => 'FRD'],
        ];

        foreach ($distributors as $distributor) {
            Distributor::factory()->create($distributor);
        }
    }

    private function seedProducts(): void
    {
        // Create 50+ realistic dental products
        $products = [
            // Composites
            ['sku' => 'ACT-001', 'name' => 'ACTIVA Presto Universal Stackable Light Cure Composite 2/Pk, A3 Shade', 'brand' => 'Pulpdent', 'category' => 'Composites', 'unit' => '2/Pk'],
            ['sku' => 'ACT-002', 'name' => 'ACTIVA Presto Universal Stackable Light Cure Composite 2/Pk, A2 Shade', 'brand' => 'Pulpdent', 'category' => 'Composites', 'unit' => '2/Pk'],
            ['sku' => '3MF-001', 'name' => '3M Filtek Supreme Ultra Universal Restorative A2B', 'brand' => '3M', 'category' => 'Composites', 'unit' => '4g Syringe'],
            ['sku' => '3MF-002', 'name' => '3M Filtek Supreme Ultra Universal Restorative A3B', 'brand' => '3M', 'category' => 'Composites', 'unit' => '4g Syringe'],
            ['sku' => 'KHR-001', 'name' => 'Kerr Harmonize Universal Composite A2', 'brand' => 'Kerr', 'category' => 'Composites', 'unit' => '4g Syringe'],

            // Cements
            ['sku' => '3MR-001', 'name' => '3M RelyX Luting Plus Automix Cement Netrl Val Pk 3/Pk', 'brand' => '3M', 'category' => 'Cements', 'unit' => '3/Pk'],
            ['sku' => '3MR-002', 'name' => '3M RelyX Unicem 2 Automix Translucent', 'brand' => '3M', 'category' => 'Cements', 'unit' => '1/Pk'],
            ['sku' => 'KMX-001', 'name' => 'Kerr Maxcem Elite Chroma Self-Etch', 'brand' => 'Kerr', 'category' => 'Cements', 'unit' => '5g Syringe'],
            ['sku' => 'GCF-001', 'name' => 'GC FujiCEM 2 Automix', 'brand' => 'GC', 'category' => 'Cements', 'unit' => '2/Pk'],
            ['sku' => 'IVR-001', 'name' => 'Ivoclar Variolink Esthetic DC', 'brand' => 'Ivoclar', 'category' => 'Cements', 'unit' => '1/Pk'],

            // Gauze & Cotton
            ['sku' => 'DCG-001', 'name' => 'Dental City 2x2 4-ply Non-Woven Gauze 35gm 5000/Case', 'brand' => 'Dental City', 'category' => 'Gauze & Cotton', 'unit' => '5000/Case'],
            ['sku' => 'NWG-001', 'name' => 'Non-Woven Gauzes, Non-Sterile, 4-Ply, 2" x 2", 5000/Pk', 'brand' => 'Generic', 'category' => 'Gauze & Cotton', 'unit' => '5000/Pk'],
            ['sku' => 'CTR-001', 'name' => 'Cotton Rolls #2 Medium 2000/Box', 'brand' => 'Generic', 'category' => 'Gauze & Cotton', 'unit' => '2000/Box'],
            ['sku' => 'GZS-001', 'name' => 'Gauze Sponges 4x4 8-Ply 200/Pk', 'brand' => 'Generic', 'category' => 'Gauze & Cotton', 'unit' => '200/Pk'],

            // Burs & Diamonds
            ['sku' => 'MSD-001', 'name' => 'Meisinger Diamonds 863G-012-FG Coarse 5/Pk', 'brand' => 'Meisinger', 'category' => 'Burs & Diamonds', 'unit' => '5/Pk'],
            ['sku' => 'MSD-002', 'name' => 'Meisinger Diamonds 863G-012-FG Medium 5/Pk', 'brand' => 'Meisinger', 'category' => 'Burs & Diamonds', 'unit' => '5/Pk'],
            ['sku' => 'SSW-001', 'name' => 'SS White Carbide Burs FG 330 10/Pk', 'brand' => 'SS White', 'category' => 'Burs & Diamonds', 'unit' => '10/Pk'],
            ['sku' => 'NTI-001', 'name' => 'NTI Diamond FG Round 801-014 5/Pk', 'brand' => 'NTI', 'category' => 'Burs & Diamonds', 'unit' => '5/Pk'],

            // Bonding Agents
            ['sku' => '3MS-001', 'name' => '3M Scotchbond Universal Adhesive Refill', 'brand' => '3M', 'category' => 'Bonding Agents', 'unit' => '5ml'],
            ['sku' => 'KOB-001', 'name' => 'Kerr OptiBond Solo Plus Refill', 'brand' => 'Kerr', 'category' => 'Bonding Agents', 'unit' => '5ml'],
            ['sku' => 'IAU-001', 'name' => 'Ivoclar Adhese Universal Refill', 'brand' => 'Ivoclar', 'category' => 'Bonding Agents', 'unit' => '5ml'],
            ['sku' => 'KCL-001', 'name' => 'Kuraray Clearfil SE Bond 2 Kit', 'brand' => 'Kuraray', 'category' => 'Bonding Agents', 'unit' => '1 Kit'],

            // Syringes
            ['sku' => 'TEC-001', 'name' => 'Tetric EvoCeram Syringe A2 3gm Refill 1/Pk', 'brand' => 'Ivoclar', 'category' => 'Syringes', 'unit' => '1/Pk'],
            ['sku' => 'TEC-002', 'name' => 'Tetric EvoCeram Syringe A3 3gm Refill 1/Pk', 'brand' => 'Ivoclar', 'category' => 'Syringes', 'unit' => '1/Pk'],
            ['sku' => 'ESQ-001', 'name' => 'Estelite Sigma Quick Syringe A2 3.8g', 'brand' => 'Tokuyama', 'category' => 'Syringes', 'unit' => '1 Syringe'],

            // Impression Materials
            ['sku' => '3MI-001', 'name' => '3M Impregum Penta Soft Medium Body', 'brand' => '3M', 'category' => 'Impression Materials', 'unit' => '1/Pk'],
            ['sku' => 'DAQ-001', 'name' => 'Dentsply Aquasil Ultra LV Refill', 'brand' => 'Dentsply', 'category' => 'Impression Materials', 'unit' => '2/Pk'],
            ['sku' => 'KT1-001', 'name' => 'Kerr Take 1 Advanced Wash', 'brand' => 'Kerr', 'category' => 'Impression Materials', 'unit' => '2/Pk'],

            // Anesthetics
            ['sku' => 'SEP-001', 'name' => 'Septodont Articaine 4% with Epi 1:100,000 50/Box', 'brand' => 'Septodont', 'category' => 'Anesthetics', 'unit' => '50/Box'],
            ['sku' => 'LID-001', 'name' => 'Lidocaine 2% with Epi 1:100,000 50/Box', 'brand' => 'Generic', 'category' => 'Anesthetics', 'unit' => '50/Box'],
            ['sku' => 'MEP-001', 'name' => 'Mepivacaine 3% Plain Carbocaine 50/Box', 'brand' => 'Carestream', 'category' => 'Anesthetics', 'unit' => '50/Box'],
        ];

        foreach ($products as $product) {
            Product::create(array_merge($product, [
                'description' => 'Professional dental supply for clinical use.',
            ]));
        }

        // Add some more generic products
        Product::factory(20)->create();
    }

    private function seedDistributorProducts(): void
    {
        $distributors = Distributor::all();
        $products = Product::all();

        foreach ($products as $product) {
            // Each product available from 2-4 distributors with different prices
            $selectedDistributors = $distributors->random(rand(2, 4));
            $basePrice = fake()->randomFloat(2, 20, 300);

            foreach ($selectedDistributors as $index => $distributor) {
                // Vary price by -15% to +20% from base
                $priceModifier = 1 + (fake()->randomFloat(2, -0.15, 0.20));
                $price = round($basePrice * $priceModifier, 2);

                // Vary delivery days: some fast, some slow
                $deliveryDays = fake()->randomElement([2, 3, 3, 5, 5, 7, 9]);

                // Vary stock status
                $stockStatus = fake()->randomElement([
                    'in_stock', 'in_stock', 'in_stock', 'in_stock',
                    'low_stock', 'backordered',
                ]);

                DistributorProduct::create([
                    'distributor_id' => $distributor->id,
                    'product_id' => $product->id,
                    'price' => $price,
                    'stock_quantity' => $stockStatus === 'in_stock' ? fake()->numberBetween(50, 500) : ($stockStatus === 'low_stock' ? fake()->numberBetween(1, 10) : 0),
                    'stock_status' => $stockStatus,
                    'delivery_days' => $deliveryDays,
                    'shipping_cost' => fake()->randomElement([0, 0, 0, 0, 9.99]),
                    'is_available' => true,
                ]);
            }
        }
    }

    private function seedProductAlternatives(): void
    {
        $products = Product::all();

        foreach ($products as $product) {
            // Find same-brand alternatives
            $sameBrandProducts = Product::where('brand', $product->brand)
                ->where('category', $product->category)
                ->where('id', '!=', $product->id)
                ->get();

            foreach ($sameBrandProducts as $alternative) {
                ProductAlternative::firstOrCreate([
                    'product_id' => $product->id,
                    'alternative_product_id' => $alternative->id,
                ], [
                    'match_type' => ProductAlternative::MATCH_TYPE_SAME_BRAND,
                    'similarity_score' => fake()->randomFloat(2, 0.90, 0.99),
                ]);
            }

            // Find similar items (same category, different brand)
            $similarProducts = Product::where('category', $product->category)
                ->where('brand', '!=', $product->brand)
                ->where('id', '!=', $product->id)
                ->limit(3)
                ->get();

            foreach ($similarProducts as $alternative) {
                ProductAlternative::firstOrCreate([
                    'product_id' => $product->id,
                    'alternative_product_id' => $alternative->id,
                ], [
                    'match_type' => ProductAlternative::MATCH_TYPE_SIMILAR_ITEM,
                    'similarity_score' => fake()->randomFloat(2, 0.70, 0.85),
                ]);
            }
        }
    }

    private function seedDemoCart(): void
    {
        // Create a demo customer
        $customer = Customer::factory()->create([
            'name' => 'Dr. Sarah Johnson',
            'email' => 'sarah.johnson@smiledental.com',
            'practice_name' => 'Smile Dental Care',
            'shipping_address' => '567 Texas Avenue',
            'shipping_city' => 'Houston',
            'shipping_state' => 'TX',
            'shipping_zip' => '77204',
        ]);

        // Create an active cart
        $cart = Cart::create([
            'customer_id' => $customer->id,
            'status' => Cart::STATUS_ACTIVE,
        ]);

        // Add items to the cart (similar to PDF screenshot)
        $distributorProducts = DistributorProduct::with(['product', 'distributor'])
            ->inRandomOrder()
            ->limit(6)
            ->get();

        foreach ($distributorProducts as $dp) {
            CartItem::create([
                'cart_id' => $cart->id,
                'distributor_product_id' => $dp->id,
                'quantity' => fake()->numberBetween(1, 5),
                'unit_price' => $dp->price,
            ]);
        }
    }
}
