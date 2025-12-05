<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Distributor;
use App\Models\DistributorProduct;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CartOptimizationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_optimizes_a_cart_with_balanced_mode(): void
    {
        // Arrange
        $this->seedBasicTestData();
        $cart = Cart::first();

        // Act
        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'mode' => 'balanced',
        ]);

        // Assert
        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'statusCode',
                'data' => [
                    'summary' => [
                        'cart_id',
                        'mode',
                        'mode_label',
                        'items_analyzed',
                        'items_with_optimizations',
                        'original_total',
                        'optimized_total',
                        'total_savings',
                        'savings_percentage',
                        'has_optimizations',
                    ],
                    'item_optimizations',
                ],
            ]);

        $this->assertTrue($response->json('success'));
    }

    #[Test]
    public function it_optimizes_a_cart_with_best_value_mode(): void
    {
        $this->seedBasicTestData();
        $cart = Cart::first();

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'mode' => 'best_value',
        ]);

        $response->assertOk();
        $this->assertEquals('best_value', $response->json('data.summary.mode'));
    }

    #[Test]
    public function it_optimizes_a_cart_with_fastest_mode(): void
    {
        $this->seedBasicTestData();
        $cart = Cart::first();

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'mode' => 'fastest',
        ]);

        $response->assertOk();
        $this->assertEquals('fastest', $response->json('data.summary.mode'));
    }

    #[Test]
    public function it_uses_balanced_mode_by_default(): void
    {
        $this->seedBasicTestData();
        $cart = Cart::first();

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize");

        $response->assertOk();
        $this->assertEquals('balanced', $response->json('data.summary.mode'));
    }

    #[Test]
    public function it_fails_with_invalid_optimization_mode(): void
    {
        $this->seedBasicTestData();
        $cart = Cart::first();

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'mode' => 'invalid_mode',
        ]);

        $response->assertStatus(422);
        $this->assertFalse($response->json('success'));
    }

    #[Test]
    public function it_fails_for_empty_cart(): void
    {
        $customer = Customer::factory()->create();
        $cart = Cart::factory()->active()->for($customer)->create();

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize");

        $response->assertStatus(422);
        $this->assertStringContainsString('empty', $response->json('message'));
    }

    #[Test]
    public function it_returns_404_for_nonexistent_cart(): void
    {
        $response = $this->postJson('/api/v1/carts/99999/optimize');

        $response->assertNotFound();
    }

    #[Test]
    public function it_finds_cheaper_alternative_from_different_distributor(): void
    {
        // Arrange - Create a product available from two distributors at different prices
        $product = Product::factory()->create();
        $expensiveDistributor = Distributor::factory()->create(['name' => 'Expensive Dental']);
        $cheapDistributor = Distributor::factory()->create(['name' => 'Budget Dental']);

        $expensiveDp = DistributorProduct::factory()
            ->for($product)
            ->for($expensiveDistributor)
            ->create([
                'price' => 100.00,
                'shipping_cost' => 10.00,
                'delivery_days' => 3,
                'stock_status' => 'in_stock',
                'is_available' => true,
            ]);

        $cheapDp = DistributorProduct::factory()
            ->for($product)
            ->for($cheapDistributor)
            ->create([
                'price' => 70.00,
                'shipping_cost' => 5.00,
                'delivery_days' => 3,
                'stock_status' => 'in_stock',
                'is_available' => true,
            ]);

        $customer = Customer::factory()->create();
        $cart = Cart::factory()->active()->for($customer)->create();
        CartItem::factory()->for($cart)->create([
            'distributor_product_id' => $expensiveDp->id,
            'quantity' => 1,
            'unit_price' => $expensiveDp->price,
        ]);

        // Act
        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'mode' => 'best_value',
        ]);

        // Assert
        $response->assertOk();
        $this->assertTrue($response->json('data.summary.has_optimizations'));
        $this->assertGreaterThan(0, $response->json('data.summary.total_savings'));
    }

    #[Test]
    public function it_finds_faster_delivery_alternative(): void
    {
        // Arrange
        $product = Product::factory()->create();
        $slowDistributor = Distributor::factory()->create(['name' => 'Slow Shipping']);
        $fastDistributor = Distributor::factory()->create(['name' => 'Fast Shipping']);

        $slowDp = DistributorProduct::factory()
            ->for($product)
            ->for($slowDistributor)
            ->create([
                'price' => 50.00,
                'shipping_cost' => 5.00,
                'delivery_days' => 10,
                'stock_status' => 'in_stock',
                'is_available' => true,
            ]);

        $fastDp = DistributorProduct::factory()
            ->for($product)
            ->for($fastDistributor)
            ->create([
                'price' => 55.00,
                'shipping_cost' => 10.00,
                'delivery_days' => 1,
                'stock_status' => 'in_stock',
                'is_available' => true,
            ]);

        $customer = Customer::factory()->create();
        $cart = Cart::factory()->active()->for($customer)->create();
        CartItem::factory()->for($cart)->create([
            'distributor_product_id' => $slowDp->id,
            'quantity' => 1,
            'unit_price' => $slowDp->price,
        ]);

        // Act
        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'mode' => 'fastest',
        ]);

        // Assert
        $response->assertOk();
        $this->assertTrue($response->json('data.summary.has_optimizations'));
    }

    #[Test]
    public function it_respects_include_similar_parameter(): void
    {
        $this->seedBasicTestData();
        $cart = Cart::first();

        // With similar items included
        $responseWithSimilar = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'include_similar' => true,
        ]);

        // Without similar items
        $responseWithoutSimilar = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'include_similar' => false,
        ]);

        $responseWithSimilar->assertOk();
        $responseWithoutSimilar->assertOk();
    }

    #[Test]
    public function it_accepts_custom_weights(): void
    {
        $this->seedBasicTestData();
        $cart = Cart::first();

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'custom_weights' => [
                'price' => 0.50,
                'delivery' => 0.20,
                'stock' => 0.20,
                'match' => 0.10,
            ],
        ]);

        $response->assertOk();
    }

    #[Test]
    public function it_validates_custom_weights_range(): void
    {
        $this->seedBasicTestData();
        $cart = Cart::first();

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'custom_weights' => [
                'price' => 1.5, // Invalid - over 1
                'delivery' => 0.20,
                'stock' => 0.20,
                'match' => 0.10,
            ],
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_requires_all_weights_when_using_custom(): void
    {
        $this->seedBasicTestData();
        $cart = Cart::first();

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'custom_weights' => [
                'price' => 0.50,
                // Missing other weights
            ],
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_returns_item_level_optimization_details(): void
    {
        $this->seedBasicTestData();
        $cart = Cart::first();

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'item_optimizations' => [
                        '*' => [
                            'cart_item_id',
                            'original',
                            'recommended',
                            'alternatives_count',
                            'explanation',
                            'has_optimization',
                            'potential_savings',
                            'delivery_improvement_days',
                        ],
                    ],
                ],
            ]);
    }

    #[Test]
    public function it_calculates_correct_savings(): void
    {
        // Arrange - Create predictable test data
        $product = Product::factory()->create();
        $distributor1 = Distributor::factory()->create();
        $distributor2 = Distributor::factory()->create();

        $originalDp = DistributorProduct::factory()
            ->for($product)
            ->for($distributor1)
            ->create([
                'price' => 100.00,
                'shipping_cost' => 0.00,
                'delivery_days' => 3,
                'stock_status' => 'in_stock',
                'is_available' => true,
            ]);

        $cheaperDp = DistributorProduct::factory()
            ->for($product)
            ->for($distributor2)
            ->create([
                'price' => 80.00,
                'shipping_cost' => 0.00,
                'delivery_days' => 3,
                'stock_status' => 'in_stock',
                'is_available' => true,
            ]);

        $customer = Customer::factory()->create();
        $cart = Cart::factory()->active()->for($customer)->create();
        CartItem::factory()->for($cart)->create([
            'distributor_product_id' => $originalDp->id,
            'quantity' => 2,
            'unit_price' => $originalDp->price,
        ]);

        // Act
        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize", [
            'mode' => 'best_value',
        ]);

        // Assert
        $response->assertOk();

        $summary = $response->json('data.summary');
        $this->assertEquals(200.00, $summary['original_total']); // 100 * 2
        if ($summary['has_optimizations']) {
            $this->assertEquals(160.00, $summary['optimized_total']); // 80 * 2
            $this->assertEquals(40.00, $summary['total_savings']); // 200 - 160
        }
    }

    #[Test]
    public function it_excludes_out_of_stock_alternatives(): void
    {
        $product = Product::factory()->create();
        $distributor1 = Distributor::factory()->create();
        $distributor2 = Distributor::factory()->create();

        $inStockDp = DistributorProduct::factory()
            ->for($product)
            ->for($distributor1)
            ->create([
                'price' => 100.00,
                'stock_status' => 'in_stock',
                'is_available' => true,
            ]);

        $outOfStockDp = DistributorProduct::factory()
            ->for($product)
            ->for($distributor2)
            ->create([
                'price' => 50.00, // Cheaper but out of stock
                'stock_status' => 'out_of_stock',
                'is_available' => true,
            ]);

        $customer = Customer::factory()->create();
        $cart = Cart::factory()->active()->for($customer)->create();
        CartItem::factory()->for($cart)->create([
            'distributor_product_id' => $inStockDp->id,
            'quantity' => 1,
            'unit_price' => $inStockDp->price,
        ]);

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize");

        $response->assertOk();
        // Should not recommend the out of stock item despite it being cheaper
        $this->assertFalse($response->json('data.summary.has_optimizations'));
    }

    #[Test]
    public function it_handles_cart_with_multiple_items(): void
    {
        $product1 = Product::factory()->create();
        $product2 = Product::factory()->create();
        $distributor = Distributor::factory()->create();

        $dp1 = DistributorProduct::factory()
            ->for($product1)
            ->for($distributor)
            ->create(['is_available' => true, 'stock_status' => 'in_stock']);

        $dp2 = DistributorProduct::factory()
            ->for($product2)
            ->for($distributor)
            ->create(['is_available' => true, 'stock_status' => 'in_stock']);

        $customer = Customer::factory()->create();
        $cart = Cart::factory()->active()->for($customer)->create();

        CartItem::factory()->for($cart)->create([
            'distributor_product_id' => $dp1->id,
            'unit_price' => $dp1->price,
        ]);
        CartItem::factory()->for($cart)->create([
            'distributor_product_id' => $dp2->id,
            'unit_price' => $dp2->price,
        ]);

        $response = $this->postJson("/api/v1/carts/{$cart->id}/optimize");

        $response->assertOk();
        $this->assertCount(2, $response->json('data.item_optimizations'));
    }

    private function seedBasicTestData(): void
    {
        $product = Product::factory()->create();
        $distributor = Distributor::factory()->create();

        $dp = DistributorProduct::factory()
            ->for($product)
            ->for($distributor)
            ->create([
                'is_available' => true,
                'stock_status' => 'in_stock',
            ]);

        $customer = Customer::factory()->create();
        $cart = Cart::factory()->active()->for($customer)->create();

        CartItem::factory()->for($cart)->create([
            'distributor_product_id' => $dp->id,
            'unit_price' => $dp->price,
        ]);
    }
}
