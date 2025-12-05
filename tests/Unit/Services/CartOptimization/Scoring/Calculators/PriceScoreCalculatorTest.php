<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CartOptimization\Scoring\Calculators;

use App\Models\DistributorProduct;
use App\Services\CartOptimization\Scoring\Calculators\PriceScoreCalculator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PriceScoreCalculator::class)]
class PriceScoreCalculatorTest extends TestCase
{
    private PriceScoreCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new PriceScoreCalculator;
    }

    #[Test]
    public function it_returns_half_score_for_same_price(): void
    {
        $original = $this->createMockDistributorProduct(100.00, 10.00);
        $alternative = $this->createMockDistributorProduct(100.00, 10.00);

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(0.5, $score);
    }

    #[Test]
    public function it_returns_high_score_for_significantly_cheaper_alternative(): void
    {
        $original = $this->createMockDistributorProduct(100.00, 10.00);
        $alternative = $this->createMockDistributorProduct(70.00, 7.00); // 30% cheaper

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(1.0, $score);
    }

    #[Test]
    public function it_returns_low_score_for_significantly_more_expensive_alternative(): void
    {
        $original = $this->createMockDistributorProduct(100.00, 10.00);
        $alternative = $this->createMockDistributorProduct(130.00, 13.00); // 30% more expensive

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(0.0, $score);
    }

    #[Test]
    #[DataProvider('priceScoreDataProvider')]
    public function it_calculates_price_score_correctly(
        float $originalPrice,
        float $originalShipping,
        float $altPrice,
        float $altShipping,
        float $expectedMinScore,
        float $expectedMaxScore
    ): void {
        $original = $this->createMockDistributorProduct($originalPrice, $originalShipping);
        $alternative = $this->createMockDistributorProduct($altPrice, $altShipping);

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertGreaterThanOrEqual($expectedMinScore, $score);
        $this->assertLessThanOrEqual($expectedMaxScore, $score);
    }

    public static function priceScoreDataProvider(): array
    {
        return [
            'same price' => [100.00, 10.00, 100.00, 10.00, 0.49, 0.51],
            '10% cheaper' => [100.00, 10.00, 90.00, 9.00, 0.65, 0.70],
            '20% cheaper' => [100.00, 10.00, 80.00, 8.00, 0.80, 0.85],
            '10% more expensive' => [100.00, 10.00, 110.00, 11.00, 0.30, 0.35],
            '20% more expensive' => [100.00, 10.00, 120.00, 12.00, 0.15, 0.20],
        ];
    }

    #[Test]
    public function it_handles_zero_original_price(): void
    {
        $original = $this->createMockDistributorProduct(0.00, 0.00);
        $alternative = $this->createMockDistributorProduct(50.00, 5.00);

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(0.5, $score);
    }

    #[Test]
    public function it_clamps_score_to_zero_one_range(): void
    {
        $original = $this->createMockDistributorProduct(100.00, 0.00);
        $alternative = $this->createMockDistributorProduct(200.00, 0.00); // 100% more expensive

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertGreaterThanOrEqual(0, $score);
        $this->assertLessThanOrEqual(1, $score);
    }

    #[Test]
    public function it_calculates_price_difference_correctly(): void
    {
        $original = $this->createMockDistributorProduct(100.00, 10.00);
        $alternative = $this->createMockDistributorProduct(80.00, 5.00);

        $difference = $this->calculator->getPriceDifference($original, $alternative);

        // Alternative total: 85.00, Original total: 110.00
        // Difference = 85 - 110 = -25 (savings)
        $this->assertEquals(-25.00, $difference);
    }

    #[Test]
    public function it_returns_positive_difference_when_alternative_is_more_expensive(): void
    {
        $original = $this->createMockDistributorProduct(80.00, 5.00);
        $alternative = $this->createMockDistributorProduct(100.00, 10.00);

        $difference = $this->calculator->getPriceDifference($original, $alternative);

        $this->assertEquals(25.00, $difference);
    }

    private function createMockDistributorProduct(float $price, float $shippingCost): DistributorProduct
    {
        $product = new DistributorProduct;
        $product->price = $price;
        $product->shipping_cost = $shippingCost;

        return $product;
    }
}
