<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CartOptimization\Scoring\Calculators;

use App\Models\DistributorProduct;
use App\Services\CartOptimization\Scoring\Calculators\DeliveryScoreCalculator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(DeliveryScoreCalculator::class)]
class DeliveryScoreCalculatorTest extends TestCase
{
    private DeliveryScoreCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new DeliveryScoreCalculator;
    }

    #[Test]
    #[DataProvider('deliveryScoreDataProvider')]
    public function it_calculates_delivery_score_correctly(int $deliveryDays, float $expectedScore): void
    {
        $original = $this->createMockDistributorProduct(3);
        $alternative = $this->createMockDistributorProduct($deliveryDays);

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals($expectedScore, $score);
    }

    public static function deliveryScoreDataProvider(): array
    {
        return [
            '1 day delivery' => [1, 1.0],
            '2 day delivery' => [2, 1.0],
            '3 day delivery' => [3, 0.8],
            '4 day delivery' => [4, 0.8],
            '5 day delivery' => [5, 0.5],
            '7 day delivery' => [7, 0.5],
            '8 day delivery' => [8, 0.3],
            '10 day delivery' => [10, 0.3],
            '11 day delivery' => [11, 0.2],
            '14 day delivery' => [14, 0.2],
            '15 day delivery' => [15, 0.1],
            '21 day delivery' => [21, 0.1],
        ];
    }

    #[Test]
    public function it_returns_excellent_score_for_same_day_delivery(): void
    {
        $original = $this->createMockDistributorProduct(5);
        $alternative = $this->createMockDistributorProduct(1);

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(1.0, $score);
    }

    #[Test]
    public function it_returns_poor_score_for_very_slow_delivery(): void
    {
        $original = $this->createMockDistributorProduct(3);
        $alternative = $this->createMockDistributorProduct(30);

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(0.1, $score);
    }

    #[Test]
    public function it_calculates_delivery_days_difference_correctly(): void
    {
        $original = $this->createMockDistributorProduct(5);
        $alternative = $this->createMockDistributorProduct(2);

        $difference = $this->calculator->getDeliveryDaysDifference($original, $alternative);

        // Alternative is 3 days faster
        $this->assertEquals(-3, $difference);
    }

    #[Test]
    public function it_returns_positive_difference_when_alternative_is_slower(): void
    {
        $original = $this->createMockDistributorProduct(2);
        $alternative = $this->createMockDistributorProduct(7);

        $difference = $this->calculator->getDeliveryDaysDifference($original, $alternative);

        $this->assertEquals(5, $difference);
    }

    #[Test]
    public function it_returns_zero_difference_for_same_delivery_days(): void
    {
        $original = $this->createMockDistributorProduct(3);
        $alternative = $this->createMockDistributorProduct(3);

        $difference = $this->calculator->getDeliveryDaysDifference($original, $alternative);

        $this->assertEquals(0, $difference);
    }

    private function createMockDistributorProduct(int $deliveryDays): DistributorProduct
    {
        $product = new DistributorProduct;
        $product->delivery_days = $deliveryDays;

        return $product;
    }
}
