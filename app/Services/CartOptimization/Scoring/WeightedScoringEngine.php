<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\Scoring;

use App\Models\DistributorProduct;
use App\Models\ProductAlternative;
use App\Services\CartOptimization\DTOs\ScoredAlternative;
use App\Services\CartOptimization\Scoring\Calculators\DeliveryScoreCalculator;
use App\Services\CartOptimization\Scoring\Calculators\MatchScoreCalculator;
use App\Services\CartOptimization\Scoring\Calculators\PriceScoreCalculator;
use App\Services\CartOptimization\Scoring\Calculators\StockScoreCalculator;

final class WeightedScoringEngine implements ScoringEngineInterface
{
    public function __construct(
        private PriceScoreCalculator $priceCalculator,
        private DeliveryScoreCalculator $deliveryCalculator,
        private StockScoreCalculator $stockCalculator,
        private MatchScoreCalculator $matchCalculator,
    ) {}

    /**
     * Score an alternative against the original item using weighted scoring.
     *
     * @param  array{price: float, delivery: float, stock: float, match: float}  $weights
     */
    public function score(
        DistributorProduct $original,
        DistributorProduct $alternative,
        array $weights,
        ?ProductAlternative $productAlternative = null
    ): ScoredAlternative {
        // Calculate individual scores
        $priceScore = $this->priceCalculator->calculate($original, $alternative);
        $deliveryScore = $this->deliveryCalculator->calculate($original, $alternative);
        $stockScore = $this->stockCalculator->calculate($original, $alternative);
        $matchScore = $this->matchCalculator->calculate($original, $alternative, $productAlternative);

        // Apply weights and calculate total
        $totalScore = ($priceScore * $weights['price'])
            + ($deliveryScore * $weights['delivery'])
            + ($stockScore * $weights['stock'])
            + ($matchScore * $weights['match']);

        // Get additional metadata
        $priceDifference = $this->priceCalculator->getPriceDifference($original, $alternative);
        $deliveryDaysDifference = $this->deliveryCalculator->getDeliveryDaysDifference($original, $alternative);
        $matchType = $this->matchCalculator->getMatchType($original, $alternative, $productAlternative);

        return new ScoredAlternative(
            distributorProduct: $alternative,
            totalScore: $totalScore,
            priceScore: $priceScore,
            deliveryScore: $deliveryScore,
            stockScore: $stockScore,
            matchScore: $matchScore,
            matchType: $matchType,
            priceDifference: $priceDifference,
            deliveryDaysDifference: $deliveryDaysDifference,
        );
    }
}
