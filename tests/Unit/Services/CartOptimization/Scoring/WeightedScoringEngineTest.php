<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CartOptimization\Scoring;

use App\Models\DistributorProduct;
use App\Models\ProductAlternative;
use App\Services\CartOptimization\DTOs\ScoredAlternative;
use App\Services\CartOptimization\Scoring\Calculators\DeliveryScoreCalculator;
use App\Services\CartOptimization\Scoring\Calculators\MatchScoreCalculator;
use App\Services\CartOptimization\Scoring\Calculators\PriceScoreCalculator;
use App\Services\CartOptimization\Scoring\Calculators\StockScoreCalculator;
use App\Services\CartOptimization\Scoring\WeightedScoringEngine;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(WeightedScoringEngine::class)]
class WeightedScoringEngineTest extends TestCase
{
    private WeightedScoringEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->engine = new WeightedScoringEngine(
            new PriceScoreCalculator,
            new DeliveryScoreCalculator,
            new StockScoreCalculator,
            new MatchScoreCalculator
        );
    }

    #[Test]
    public function it_returns_a_scored_alternative(): void
    {
        $original = $this->createDistributorProduct(1, 100, 100.00, 5.00, 3, 'in_stock');
        $alternative = $this->createDistributorProduct(2, 100, 90.00, 5.00, 2, 'in_stock');

        $weights = ['price' => 0.35, 'delivery' => 0.30, 'stock' => 0.20, 'match' => 0.15];

        $result = $this->engine->score($original, $alternative, $weights);

        $this->assertInstanceOf(ScoredAlternative::class, $result);
    }

    #[Test]
    public function it_calculates_total_score_using_weights(): void
    {
        $original = $this->createDistributorProduct(1, 100, 100.00, 10.00, 5, 'in_stock');
        $alternative = $this->createDistributorProduct(2, 100, 80.00, 8.00, 2, 'in_stock');

        $weights = ['price' => 0.50, 'delivery' => 0.30, 'stock' => 0.10, 'match' => 0.10];

        $result = $this->engine->score($original, $alternative, $weights);

        // Total score should be weighted sum of individual scores
        $expectedTotal = ($result->priceScore * 0.50)
            + ($result->deliveryScore * 0.30)
            + ($result->stockScore * 0.10)
            + ($result->matchScore * 0.10);

        $this->assertEquals($expectedTotal, $result->totalScore);
    }

    #[Test]
    public function it_includes_price_difference_in_result(): void
    {
        $original = $this->createDistributorProduct(1, 100, 100.00, 10.00, 3, 'in_stock');
        $alternative = $this->createDistributorProduct(2, 100, 80.00, 5.00, 3, 'in_stock');

        $weights = ['price' => 0.35, 'delivery' => 0.30, 'stock' => 0.20, 'match' => 0.15];

        $result = $this->engine->score($original, $alternative, $weights);

        // Original: 110, Alternative: 85, Difference: -25 (savings)
        $this->assertEquals(-25.00, $result->priceDifference);
    }

    #[Test]
    public function it_includes_delivery_days_difference_in_result(): void
    {
        $original = $this->createDistributorProduct(1, 100, 100.00, 10.00, 5, 'in_stock');
        $alternative = $this->createDistributorProduct(2, 100, 100.00, 10.00, 2, 'in_stock');

        $weights = ['price' => 0.35, 'delivery' => 0.30, 'stock' => 0.20, 'match' => 0.15];

        $result = $this->engine->score($original, $alternative, $weights);

        // Alternative is 3 days faster
        $this->assertEquals(-3, $result->deliveryDaysDifference);
    }

    #[Test]
    public function it_includes_match_type_in_result(): void
    {
        $original = $this->createDistributorProduct(1, 100, 100.00, 10.00, 3, 'in_stock');
        $alternative = $this->createDistributorProduct(2, 100, 100.00, 10.00, 3, 'in_stock');

        $weights = ['price' => 0.35, 'delivery' => 0.30, 'stock' => 0.20, 'match' => 0.15];

        $result = $this->engine->score($original, $alternative, $weights);

        $this->assertEquals('same_product', $result->matchType);
    }

    #[Test]
    public function it_uses_product_alternative_for_match_type(): void
    {
        $original = $this->createDistributorProduct(1, 100, 100.00, 10.00, 3, 'in_stock');
        $alternative = $this->createDistributorProduct(2, 200, 100.00, 10.00, 3, 'in_stock');

        $productAlternative = new ProductAlternative;
        $productAlternative->match_type = 'same_brand';
        $productAlternative->similarity_score = 0.90;

        $weights = ['price' => 0.35, 'delivery' => 0.30, 'stock' => 0.20, 'match' => 0.15];

        $result = $this->engine->score($original, $alternative, $weights, $productAlternative);

        $this->assertEquals('same_brand', $result->matchType);
        $this->assertEquals(0.90, $result->matchScore);
    }

    #[Test]
    public function it_calculates_all_individual_scores(): void
    {
        $original = $this->createDistributorProduct(1, 100, 100.00, 10.00, 5, 'low_stock');
        $alternative = $this->createDistributorProduct(2, 100, 80.00, 5.00, 2, 'in_stock');

        $weights = ['price' => 0.25, 'delivery' => 0.25, 'stock' => 0.25, 'match' => 0.25];

        $result = $this->engine->score($original, $alternative, $weights);

        // All scores should be between 0 and 1
        $this->assertGreaterThanOrEqual(0, $result->priceScore);
        $this->assertLessThanOrEqual(1, $result->priceScore);

        $this->assertGreaterThanOrEqual(0, $result->deliveryScore);
        $this->assertLessThanOrEqual(1, $result->deliveryScore);

        $this->assertGreaterThanOrEqual(0, $result->stockScore);
        $this->assertLessThanOrEqual(1, $result->stockScore);

        $this->assertGreaterThanOrEqual(0, $result->matchScore);
        $this->assertLessThanOrEqual(1, $result->matchScore);
    }

    #[Test]
    public function it_assigns_distributor_product_to_result(): void
    {
        $original = $this->createDistributorProduct(1, 100, 100.00, 10.00, 3, 'in_stock');
        $alternative = $this->createDistributorProduct(2, 100, 100.00, 10.00, 3, 'in_stock');

        $weights = ['price' => 0.35, 'delivery' => 0.30, 'stock' => 0.20, 'match' => 0.15];

        $result = $this->engine->score($original, $alternative, $weights);

        $this->assertSame($alternative, $result->distributorProduct);
    }

    private function createDistributorProduct(
        int $id,
        int $productId,
        float $price,
        float $shippingCost,
        int $deliveryDays,
        string $stockStatus
    ): DistributorProduct {
        $product = new DistributorProduct;
        $product->id = $id;
        $product->product_id = $productId;
        $product->price = $price;
        $product->shipping_cost = $shippingCost;
        $product->delivery_days = $deliveryDays;
        $product->stock_status = $stockStatus;

        return $product;
    }
}
