<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\Scoring\Calculators;

use App\Models\DistributorProduct;
use App\Models\ProductAlternative;

final class MatchScoreCalculator
{
    /**
     * Calculate match score (0-1). Higher score = closer match to original.
     *
     * Scores based on match type:
     * - exact (same distributor product) = 1.0
     * - same_product (same product, different distributor) = 0.95
     * - same_brand = uses similarity_score (typically 0.85-0.95)
     * - similar_item = uses similarity_score (typically 0.70-0.85)
     */
    public function calculate(
        DistributorProduct $original,
        DistributorProduct $alternative,
        ?ProductAlternative $productAlternative = null
    ): float {
        // Exact same distributor product
        if ($original->id === $alternative->id) {
            return 1.0;
        }

        // Same product, different distributor
        if ($original->product_id === $alternative->product_id) {
            return 0.95;
        }

        // Use similarity score from product alternative if available
        if ($productAlternative !== null) {
            return (float) $productAlternative->similarity_score;
        }

        // Default for unknown alternatives
        return 0.5;
    }

    /**
     * Get match type label.
     */
    public function getMatchType(
        DistributorProduct $original,
        DistributorProduct $alternative,
        ?ProductAlternative $productAlternative = null
    ): string {
        if ($original->id === $alternative->id) {
            return 'exact';
        }

        if ($original->product_id === $alternative->product_id) {
            return 'same_product';
        }

        if ($productAlternative !== null) {
            return $productAlternative->match_type;
        }

        return 'unknown';
    }
}
