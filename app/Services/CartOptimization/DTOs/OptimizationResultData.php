<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\DTOs;

use App\Models\Cart;
use Illuminate\Support\Collection;

final readonly class OptimizationResultData
{
    /**
     * @param  Collection<int, ItemOptimization>  $itemOptimizations
     */
    public function __construct(
        public Cart $cart,
        public OptimizationRequest $request,
        public Collection $itemOptimizations,
        public float $originalTotal,
        public float $optimizedTotal,
    ) {}

    public function getTotalSavings(): float
    {
        return $this->originalTotal - $this->optimizedTotal;
    }

    public function getSavingsPercentage(): float
    {
        if ($this->originalTotal <= 0) {
            return 0;
        }

        return ($this->getTotalSavings() / $this->originalTotal) * 100;
    }

    public function getItemsAnalyzed(): int
    {
        return $this->itemOptimizations->count();
    }

    public function getItemsWithOptimizations(): int
    {
        return $this->itemOptimizations->filter(fn (ItemOptimization $item) => $item->hasOptimization)->count();
    }

    public function hasOptimizations(): bool
    {
        return $this->getItemsWithOptimizations() > 0;
    }

    /**
     * @return array{
     *     summary: array{
     *         cart_id: int,
     *         mode: string,
     *         mode_label: string,
     *         items_analyzed: int,
     *         items_with_optimizations: int,
     *         original_total: float,
     *         optimized_total: float,
     *         total_savings: float,
     *         savings_percentage: float,
     *         has_optimizations: bool
     *     },
     *     item_optimizations: array
     * }
     */
    public function toArray(): array
    {
        return [
            'summary' => [
                'cart_id' => $this->cart->id,
                'mode' => $this->request->mode->value,
                'mode_label' => $this->request->mode->getLabel(),
                'items_analyzed' => $this->getItemsAnalyzed(),
                'items_with_optimizations' => $this->getItemsWithOptimizations(),
                'original_total' => round($this->originalTotal, 2),
                'optimized_total' => round($this->optimizedTotal, 2),
                'total_savings' => round($this->getTotalSavings(), 2),
                'savings_percentage' => round($this->getSavingsPercentage(), 2),
                'has_optimizations' => $this->hasOptimizations(),
            ],
            'item_optimizations' => $this->itemOptimizations
                ->map(fn (ItemOptimization $item) => $item->toArray())
                ->toArray(),
        ];
    }
}
