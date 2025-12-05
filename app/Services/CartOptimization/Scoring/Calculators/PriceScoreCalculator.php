<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\Scoring\Calculators;

use App\Models\DistributorProduct;

final class PriceScoreCalculator
{
    /**
     * Calculate price score (0-1). Higher score = better price (lower cost).
     *
     * Uses a relative comparison: if alternative is cheaper, score approaches 1.
     * If alternative is more expensive, score approaches 0.
     */
    public function calculate(DistributorProduct $original, DistributorProduct $alternative): float
    {
        $originalPrice = (float) $original->price + (float) $original->shipping_cost;
        $alternativePrice = (float) $alternative->price + (float) $alternative->shipping_cost;

        if ($originalPrice <= 0) {
            return 0.5;
        }

        // Calculate percentage difference
        $priceDifference = $originalPrice - $alternativePrice;
        $percentageDifference = $priceDifference / $originalPrice;

        // Convert to 0-1 scale where:
        // - 30%+ cheaper = 1.0
        // - Same price = 0.5
        // - 30%+ more expensive = 0.0
        $score = 0.5 + ($percentageDifference / 0.6);

        return max(0, min(1, $score));
    }

    /**
     * Get the price difference (negative = savings, positive = more expensive).
     */
    public function getPriceDifference(DistributorProduct $original, DistributorProduct $alternative): float
    {
        $originalPrice = (float) $original->price + (float) $original->shipping_cost;
        $alternativePrice = (float) $alternative->price + (float) $alternative->shipping_cost;

        return $alternativePrice - $originalPrice;
    }
}
