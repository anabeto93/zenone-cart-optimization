<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\Scoring\Calculators;

use App\Models\DistributorProduct;

final class StockScoreCalculator
{
    /**
     * Calculate stock score (0-1). Higher score = better availability.
     *
     * Scores based on stock status:
     * - in_stock = 1.0
     * - low_stock = 0.6
     * - backordered = 0.2
     * - out_of_stock = 0.0
     */
    public function calculate(DistributorProduct $original, DistributorProduct $alternative): float
    {
        return $this->getStatusScore($alternative->stock_status);
    }

    private function getStatusScore(string $status): float
    {
        return match ($status) {
            'in_stock' => 1.0,
            'low_stock' => 0.6,
            'backordered' => 0.2,
            'out_of_stock' => 0.0,
            default => 0.5,
        };
    }

    /**
     * Check if stock status is acceptable.
     */
    public function isAcceptable(DistributorProduct $alternative): bool
    {
        return in_array($alternative->stock_status, ['in_stock', 'low_stock'], true);
    }
}
