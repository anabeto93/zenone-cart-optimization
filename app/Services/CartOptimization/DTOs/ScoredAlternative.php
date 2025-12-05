<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\DTOs;

use App\Models\DistributorProduct;

final readonly class ScoredAlternative
{
    public function __construct(
        public DistributorProduct $distributorProduct,
        public float $totalScore,
        public float $priceScore,
        public float $deliveryScore,
        public float $stockScore,
        public float $matchScore,
        public string $matchType,
        public float $priceDifference,
        public int $deliveryDaysDifference,
    ) {}

    /**
     * @return array{
     *     distributor_product_id: int,
     *     product_id: int,
     *     product_name: string,
     *     distributor_id: int,
     *     distributor_name: string,
     *     price: float,
     *     delivery_days: int,
     *     stock_status: string,
     *     match_type: string,
     *     total_score: float,
     *     score_breakdown: array{price: float, delivery: float, stock: float, match: float},
     *     price_difference: float,
     *     delivery_days_difference: int
     * }
     */
    public function toArray(): array
    {
        return [
            'distributor_product_id' => $this->distributorProduct->id,
            'product_id' => $this->distributorProduct->product_id,
            'product_name' => $this->distributorProduct->product->name,
            'distributor_id' => $this->distributorProduct->distributor_id,
            'distributor_name' => $this->distributorProduct->distributor->name,
            'price' => (float) $this->distributorProduct->price,
            'delivery_days' => $this->distributorProduct->delivery_days,
            'stock_status' => $this->distributorProduct->stock_status,
            'match_type' => $this->matchType,
            'total_score' => round($this->totalScore, 4),
            'score_breakdown' => [
                'price' => round($this->priceScore, 4),
                'delivery' => round($this->deliveryScore, 4),
                'stock' => round($this->stockScore, 4),
                'match' => round($this->matchScore, 4),
            ],
            'price_difference' => round($this->priceDifference, 2),
            'delivery_days_difference' => $this->deliveryDaysDifference,
        ];
    }

    public function isBetterThan(self $other): bool
    {
        return $this->totalScore > $other->totalScore;
    }

    public function hasSavings(): bool
    {
        return $this->priceDifference < 0;
    }

    public function isFasterDelivery(): bool
    {
        return $this->deliveryDaysDifference < 0;
    }
}
