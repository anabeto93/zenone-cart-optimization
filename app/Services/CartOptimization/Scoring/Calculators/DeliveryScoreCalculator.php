<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\Scoring\Calculators;

use App\Models\DistributorProduct;

final class DeliveryScoreCalculator
{
    private const MAX_DELIVERY_DAYS = 14;

    /**
     * Calculate delivery score (0-1). Higher score = faster delivery.
     *
     * Uses absolute scale where:
     * - 1-2 days = 1.0 (excellent)
     * - 3-4 days = 0.8 (good)
     * - 5-7 days = 0.5 (acceptable)
     * - 8-14 days = 0.2-0.4 (slow)
     * - 14+ days = 0.1 (very slow)
     */
    public function calculate(DistributorProduct $original, DistributorProduct $alternative): float
    {
        $deliveryDays = $alternative->delivery_days;

        return match (true) {
            $deliveryDays <= 2 => 1.0,
            $deliveryDays <= 4 => 0.8,
            $deliveryDays <= 7 => 0.5,
            $deliveryDays <= 10 => 0.3,
            $deliveryDays <= self::MAX_DELIVERY_DAYS => 0.2,
            default => 0.1,
        };
    }

    /**
     * Get delivery days difference (negative = faster, positive = slower).
     */
    public function getDeliveryDaysDifference(DistributorProduct $original, DistributorProduct $alternative): int
    {
        return $alternative->delivery_days - $original->delivery_days;
    }
}
