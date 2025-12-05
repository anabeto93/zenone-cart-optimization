<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CartOptimization\Scoring\Calculators;

use App\Models\DistributorProduct;
use App\Models\ProductAlternative;
use App\Services\CartOptimization\Scoring\Calculators\MatchScoreCalculator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(MatchScoreCalculator::class)]
class MatchScoreCalculatorTest extends TestCase
{
    private MatchScoreCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new MatchScoreCalculator;
    }

    #[Test]
    public function it_returns_perfect_score_for_exact_same_product(): void
    {
        $product = $this->createMockDistributorProduct(1, 100);

        $score = $this->calculator->calculate($product, $product);

        $this->assertEquals(1.0, $score);
    }

    #[Test]
    public function it_returns_high_score_for_same_product_different_distributor(): void
    {
        $original = $this->createMockDistributorProduct(1, 100);
        $alternative = $this->createMockDistributorProduct(2, 100); // Same product_id

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(0.95, $score);
    }

    #[Test]
    public function it_uses_similarity_score_from_product_alternative(): void
    {
        $original = $this->createMockDistributorProduct(1, 100);
        $alternative = $this->createMockDistributorProduct(2, 200); // Different product

        $productAlternative = new ProductAlternative;
        $productAlternative->similarity_score = 0.85;

        $score = $this->calculator->calculate($original, $alternative, $productAlternative);

        $this->assertEquals(0.85, $score);
    }

    #[Test]
    public function it_returns_default_score_for_unknown_alternative(): void
    {
        $original = $this->createMockDistributorProduct(1, 100);
        $alternative = $this->createMockDistributorProduct(2, 200); // Different product

        $score = $this->calculator->calculate($original, $alternative);

        $this->assertEquals(0.5, $score);
    }

    #[Test]
    public function it_returns_exact_match_type_for_same_distributor_product(): void
    {
        $product = $this->createMockDistributorProduct(1, 100);

        $matchType = $this->calculator->getMatchType($product, $product);

        $this->assertEquals('exact', $matchType);
    }

    #[Test]
    public function it_returns_same_product_match_type_for_different_distributor(): void
    {
        $original = $this->createMockDistributorProduct(1, 100);
        $alternative = $this->createMockDistributorProduct(2, 100);

        $matchType = $this->calculator->getMatchType($original, $alternative);

        $this->assertEquals('same_product', $matchType);
    }

    #[Test]
    public function it_returns_match_type_from_product_alternative(): void
    {
        $original = $this->createMockDistributorProduct(1, 100);
        $alternative = $this->createMockDistributorProduct(2, 200);

        $productAlternative = new ProductAlternative;
        $productAlternative->match_type = 'same_brand';

        $matchType = $this->calculator->getMatchType($original, $alternative, $productAlternative);

        $this->assertEquals('same_brand', $matchType);
    }

    #[Test]
    public function it_returns_unknown_match_type_when_no_alternative_info(): void
    {
        $original = $this->createMockDistributorProduct(1, 100);
        $alternative = $this->createMockDistributorProduct(2, 200);

        $matchType = $this->calculator->getMatchType($original, $alternative);

        $this->assertEquals('unknown', $matchType);
    }

    #[Test]
    public function it_handles_similar_item_match_type(): void
    {
        $original = $this->createMockDistributorProduct(1, 100);
        $alternative = $this->createMockDistributorProduct(2, 200);

        $productAlternative = new ProductAlternative;
        $productAlternative->match_type = 'similar_item';
        $productAlternative->similarity_score = 0.75;

        $score = $this->calculator->calculate($original, $alternative, $productAlternative);
        $matchType = $this->calculator->getMatchType($original, $alternative, $productAlternative);

        $this->assertEquals(0.75, $score);
        $this->assertEquals('similar_item', $matchType);
    }

    private function createMockDistributorProduct(int $id, int $productId): DistributorProduct
    {
        $product = new DistributorProduct;
        $product->id = $id;
        $product->product_id = $productId;

        return $product;
    }
}
