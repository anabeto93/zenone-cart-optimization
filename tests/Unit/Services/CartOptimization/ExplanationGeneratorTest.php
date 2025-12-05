<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CartOptimization;

use App\Models\CartItem;
use App\Models\Distributor;
use App\Models\DistributorProduct;
use App\Models\Product;
use App\Services\CartOptimization\DTOs\ScoredAlternative;
use App\Services\CartOptimization\ExplanationGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(ExplanationGenerator::class)]
class ExplanationGeneratorTest extends TestCase
{
    private ExplanationGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new ExplanationGenerator;
    }

    #[Test]
    public function it_returns_default_message_when_no_recommendation(): void
    {
        $cartItem = $this->createCartItem();

        $explanation = $this->generator->generate($cartItem, null);

        $this->assertEquals('No better alternatives found. Current selection is optimal.', $explanation);
    }

    #[Test]
    public function it_explains_price_savings(): void
    {
        $cartItem = $this->createCartItem();
        $alternative = $this->createScoredAlternative(
            priceDifference: -5.50,
            matchType: 'same_product'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('Save $5.50 per unit', $explanation);
    }

    #[Test]
    public function it_explains_price_increase(): void
    {
        $cartItem = $this->createCartItem();
        $alternative = $this->createScoredAlternative(
            priceDifference: 3.25,
            matchType: 'same_product'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('$3.25 more per unit', $explanation);
    }

    #[Test]
    public function it_explains_faster_delivery_single_day(): void
    {
        $cartItem = $this->createCartItem();
        $alternative = $this->createScoredAlternative(
            deliveryDaysDifference: -1,
            matchType: 'same_product'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('1 day faster delivery', $explanation);
    }

    #[Test]
    public function it_explains_faster_delivery_multiple_days(): void
    {
        $cartItem = $this->createCartItem();
        $alternative = $this->createScoredAlternative(
            deliveryDaysDifference: -3,
            matchType: 'same_product'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('3 days faster delivery', $explanation);
    }

    #[Test]
    public function it_explains_slower_delivery(): void
    {
        $cartItem = $this->createCartItem();
        $alternative = $this->createScoredAlternative(
            deliveryDaysDifference: 2,
            matchType: 'same_product'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('2 days slower delivery', $explanation);
    }

    #[Test]
    public function it_explains_same_brand_match(): void
    {
        $cartItem = $this->createCartItem();
        $alternative = $this->createScoredAlternative(matchType: 'same_brand');

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('Same brand alternative', $explanation);
    }

    #[Test]
    public function it_explains_similar_item_match(): void
    {
        $cartItem = $this->createCartItem();
        $alternative = $this->createScoredAlternative(matchType: 'similar_item');

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('Similar item from a different brand', $explanation);
    }

    #[Test]
    public function it_does_not_explain_exact_match(): void
    {
        $cartItem = $this->createCartItem();
        $alternative = $this->createScoredAlternative(matchType: 'exact');

        $explanation = $this->generator->generate($cartItem, $alternative);

        // Exact match doesn't add match type explanation
        $this->assertEquals('Recommended based on overall optimization score.', $explanation);
    }

    #[Test]
    public function it_explains_improved_stock_from_backordered(): void
    {
        $cartItem = $this->createCartItem(stockStatus: 'backordered');
        $alternative = $this->createScoredAlternative(
            matchType: 'same_product',
            stockStatus: 'in_stock'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('In stock (vs backordered)', $explanation);
    }

    #[Test]
    public function it_explains_improved_stock_from_low_stock(): void
    {
        $cartItem = $this->createCartItem(stockStatus: 'low_stock');
        $alternative = $this->createScoredAlternative(
            matchType: 'same_product',
            stockStatus: 'in_stock'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('Better stock availability', $explanation);
    }

    #[Test]
    public function it_warns_about_backordered_alternative(): void
    {
        $cartItem = $this->createCartItem(stockStatus: 'in_stock');
        $alternative = $this->createScoredAlternative(
            matchType: 'same_product',
            stockStatus: 'backordered'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('Note: Item is backordered', $explanation);
    }

    #[Test]
    public function it_explains_different_distributor(): void
    {
        $cartItem = $this->createCartItem(distributorId: 1);
        $alternative = $this->createScoredAlternative(
            matchType: 'same_product',
            distributorId: 2,
            distributorName: 'Dental City'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('from Dental City', $explanation);
    }

    #[Test]
    public function it_generates_no_alternatives_explanation(): void
    {
        $cartItem = $this->createCartItem(productName: 'Dental Composite A2');

        $explanation = $this->generator->generateNoAlternatives($cartItem);

        $this->assertEquals('No alternatives available for Dental Composite A2.', $explanation);
    }

    #[Test]
    public function it_combines_multiple_explanations(): void
    {
        $cartItem = $this->createCartItem(distributorId: 1, stockStatus: 'low_stock');
        $alternative = $this->createScoredAlternative(
            priceDifference: -10.00,
            deliveryDaysDifference: -2,
            matchType: 'same_product',
            stockStatus: 'in_stock',
            distributorId: 2,
            distributorName: 'DDS Dental'
        );

        $explanation = $this->generator->generate($cartItem, $alternative);

        $this->assertStringContainsString('Save $10.00 per unit', $explanation);
        $this->assertStringContainsString('2 days faster delivery', $explanation);
        $this->assertStringContainsString('Better stock availability', $explanation);
        $this->assertStringContainsString('from DDS Dental', $explanation);
    }

    private function createCartItem(
        int $distributorId = 1,
        string $stockStatus = 'in_stock',
        string $productName = 'Test Product'
    ): CartItem {
        $product = new Product;
        $product->name = $productName;

        $distributor = new Distributor;
        $distributor->id = $distributorId;

        $dp = new DistributorProduct;
        $dp->distributor_id = $distributorId;
        $dp->stock_status = $stockStatus;
        $dp->setRelation('product', $product);
        $dp->setRelation('distributor', $distributor);

        $cartItem = new CartItem;
        $cartItem->setRelation('distributorProduct', $dp);

        return $cartItem;
    }

    private function createScoredAlternative(
        float $priceDifference = 0.0,
        int $deliveryDaysDifference = 0,
        string $matchType = 'same_product',
        string $stockStatus = 'in_stock',
        int $distributorId = 1,
        string $distributorName = 'Default Distributor'
    ): ScoredAlternative {
        $distributor = new Distributor;
        $distributor->id = $distributorId;
        $distributor->name = $distributorName;

        $dp = new DistributorProduct;
        $dp->distributor_id = $distributorId;
        $dp->stock_status = $stockStatus;
        $dp->setRelation('distributor', $distributor);

        return new ScoredAlternative(
            distributorProduct: $dp,
            totalScore: 0.8,
            priceScore: 0.7,
            deliveryScore: 0.8,
            stockScore: 1.0,
            matchScore: 0.95,
            matchType: $matchType,
            priceDifference: $priceDifference,
            deliveryDaysDifference: $deliveryDaysDifference
        );
    }
}
