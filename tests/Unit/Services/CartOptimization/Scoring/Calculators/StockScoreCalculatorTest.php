<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CartOptimization\Scoring\Calculators;

use App\Models\DistributorProduct;
use App\Services\CartOptimization\Scoring\Calculators\StockScoreCalculator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(StockScoreCalculator::class)]
class StockScoreCalculatorTest extends TestCase
{
    private StockScoreCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new StockScoreCalculator;
    }

    #[Test]
    #[DataProvider('stockScoreDataProvider')]
    public function it_calculates_stock_score_correctly(string $stockStatus, float $expectedScore): void
    {
        $original = $this->createMockDistributorProduct('in_stock');
        $alternative = $this->createMockDistributorProduct($stockStatus);

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals($expectedScore, $score);
    }

    public static function stockScoreDataProvider(): array
    {
        return [
            'in stock' => ['in_stock', 1.0],
            'low stock' => ['low_stock', 0.6],
            'backordered' => ['backordered', 0.2],
            'out of stock' => ['out_of_stock', 0.0],
        ];
    }

    #[Test]
    public function it_returns_default_score_for_unknown_status(): void
    {
        $original = $this->createMockDistributorProduct('in_stock');
        $alternative = $this->createMockDistributorProduct('unknown_status');

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(0.5, $score);
    }

    #[Test]
    #[DataProvider('acceptableStatusDataProvider')]
    public function it_correctly_identifies_acceptable_stock_status(string $stockStatus, bool $expectedAcceptable): void
    {
        $alternative = $this->createMockDistributorProduct($stockStatus);

        $isAcceptable = $this->calculator->isAcceptable($alternative);

        $this->assertEquals($expectedAcceptable, $isAcceptable);
    }

    public static function acceptableStatusDataProvider(): array
    {
        return [
            'in stock is acceptable' => ['in_stock', true],
            'low stock is acceptable' => ['low_stock', true],
            'backordered is not acceptable' => ['backordered', false],
            'out of stock is not acceptable' => ['out_of_stock', false],
        ];
    }

    #[Test]
    public function it_ignores_original_product_status_when_calculating(): void
    {
        // Even if original is out of stock, we score based on alternative's status
        $original = $this->createMockDistributorProduct('out_of_stock');
        $alternative = $this->createMockDistributorProduct('in_stock');

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(1.0, $score);
    }

    private function createMockDistributorProduct(string $stockStatus): DistributorProduct
    {
        $product = new DistributorProduct;
        $product->stock_status = $stockStatus;

        return $product;
    }
}
