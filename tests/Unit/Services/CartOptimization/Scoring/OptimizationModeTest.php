<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CartOptimization\Scoring;

use App\Services\CartOptimization\Scoring\OptimizationMode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(OptimizationMode::class)]
class OptimizationModeTest extends TestCase
{
    #[Test]
    public function it_has_three_modes(): void
    {
        $cases = OptimizationMode::cases();

        $this->assertCount(3, $cases);
        $this->assertContains(OptimizationMode::BestValue, $cases);
        $this->assertContains(OptimizationMode::Fastest, $cases);
        $this->assertContains(OptimizationMode::Balanced, $cases);
    }

    #[Test]
    #[DataProvider('modeValuesDataProvider')]
    public function it_has_correct_string_values(OptimizationMode $mode, string $expectedValue): void
    {
        $this->assertEquals($expectedValue, $mode->value);
    }

    public static function modeValuesDataProvider(): array
    {
        return [
            'best value' => [OptimizationMode::BestValue, 'best_value'],
            'fastest' => [OptimizationMode::Fastest, 'fastest'],
            'balanced' => [OptimizationMode::Balanced, 'balanced'],
        ];
    }

    #[Test]
    public function it_returns_correct_weights_for_best_value_mode(): void
    {
        $weights = OptimizationMode::BestValue->getWeights();

        $this->assertEquals(0.60, $weights['price']);
        $this->assertEquals(0.15, $weights['delivery']);
        $this->assertEquals(0.15, $weights['stock']);
        $this->assertEquals(0.10, $weights['match']);
    }

    #[Test]
    public function it_returns_correct_weights_for_fastest_mode(): void
    {
        $weights = OptimizationMode::Fastest->getWeights();

        $this->assertEquals(0.15, $weights['price']);
        $this->assertEquals(0.60, $weights['delivery']);
        $this->assertEquals(0.15, $weights['stock']);
        $this->assertEquals(0.10, $weights['match']);
    }

    #[Test]
    public function it_returns_correct_weights_for_balanced_mode(): void
    {
        $weights = OptimizationMode::Balanced->getWeights();

        $this->assertEquals(0.35, $weights['price']);
        $this->assertEquals(0.30, $weights['delivery']);
        $this->assertEquals(0.20, $weights['stock']);
        $this->assertEquals(0.15, $weights['match']);
    }

    #[Test]
    #[DataProvider('weightsSumDataProvider')]
    public function it_returns_weights_that_sum_to_one(OptimizationMode $mode): void
    {
        $weights = $mode->getWeights();
        $sum = array_sum($weights);

        $this->assertEqualsWithDelta(1.0, $sum, 0.0001);
    }

    public static function weightsSumDataProvider(): array
    {
        return [
            'best value' => [OptimizationMode::BestValue],
            'fastest' => [OptimizationMode::Fastest],
            'balanced' => [OptimizationMode::Balanced],
        ];
    }

    #[Test]
    #[DataProvider('labelsDataProvider')]
    public function it_returns_correct_labels(OptimizationMode $mode, string $expectedLabel): void
    {
        $this->assertEquals($expectedLabel, $mode->getLabel());
    }

    public static function labelsDataProvider(): array
    {
        return [
            'best value' => [OptimizationMode::BestValue, 'Best Value'],
            'fastest' => [OptimizationMode::Fastest, 'Fastest Delivery'],
            'balanced' => [OptimizationMode::Balanced, 'Balanced'],
        ];
    }

    #[Test]
    #[DataProvider('descriptionsDataProvider')]
    public function it_returns_non_empty_descriptions(OptimizationMode $mode): void
    {
        $description = $mode->getDescription();

        $this->assertNotEmpty($description);
        $this->assertIsString($description);
    }

    public static function descriptionsDataProvider(): array
    {
        return [
            'best value' => [OptimizationMode::BestValue],
            'fastest' => [OptimizationMode::Fastest],
            'balanced' => [OptimizationMode::Balanced],
        ];
    }

    #[Test]
    public function it_can_be_created_from_string(): void
    {
        $mode = OptimizationMode::from('balanced');

        $this->assertEquals(OptimizationMode::Balanced, $mode);
    }

    #[Test]
    public function it_throws_exception_for_invalid_value(): void
    {
        $this->expectException(\ValueError::class);

        OptimizationMode::from('invalid');
    }

    #[Test]
    public function it_returns_null_for_try_from_with_invalid_value(): void
    {
        $mode = OptimizationMode::tryFrom('invalid');

        $this->assertNull($mode);
    }
}
