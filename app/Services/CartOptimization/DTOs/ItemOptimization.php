<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\DTOs;

use App\Models\CartItem;
use Illuminate\Support\Collection;

final readonly class ItemOptimization
{
    /**
     * @param  Collection<int, ScoredAlternative>  $alternatives
     */
    public function __construct(
        public CartItem $originalItem,
        public ?ScoredAlternative $recommendedAlternative,
        public Collection $alternatives,
        public string $explanation,
        public bool $hasOptimization,
    ) {}

    public function getSavings(): float
    {
        if (! $this->hasOptimization || $this->recommendedAlternative === null) {
            return 0;
        }

        return -$this->recommendedAlternative->priceDifference * $this->originalItem->quantity;
    }

    public function getDeliveryImprovement(): int
    {
        if (! $this->hasOptimization || $this->recommendedAlternative === null) {
            return 0;
        }

        return -$this->recommendedAlternative->deliveryDaysDifference;
    }

    /**
     * @return array{
     *     cart_item_id: int,
     *     original: array,
     *     recommended: array|null,
     *     alternatives_count: int,
     *     alternatives: array,
     *     explanation: string,
     *     has_optimization: bool,
     *     potential_savings: float,
     *     delivery_improvement_days: int
     * }
     */
    public function toArray(): array
    {
        $originalDp = $this->originalItem->distributorProduct;

        return [
            'cart_item_id' => $this->originalItem->id,
            'original' => [
                'distributor_product_id' => $originalDp->id,
                'product_id' => $originalDp->product_id,
                'product_name' => $originalDp->product->name,
                'distributor_id' => $originalDp->distributor_id,
                'distributor_name' => $originalDp->distributor->name,
                'quantity' => $this->originalItem->quantity,
                'unit_price' => (float) $this->originalItem->unit_price,
                'subtotal' => $this->originalItem->getSubtotal(),
                'delivery_days' => $originalDp->delivery_days,
                'stock_status' => $originalDp->stock_status,
            ],
            'recommended' => $this->recommendedAlternative?->toArray(),
            'alternatives_count' => $this->alternatives->count(),
            'alternatives' => $this->alternatives->map(fn (ScoredAlternative $alt) => $alt->toArray())->toArray(),
            'explanation' => $this->explanation,
            'has_optimization' => $this->hasOptimization,
            'potential_savings' => round($this->getSavings(), 2),
            'delivery_improvement_days' => $this->getDeliveryImprovement(),
        ];
    }
}
