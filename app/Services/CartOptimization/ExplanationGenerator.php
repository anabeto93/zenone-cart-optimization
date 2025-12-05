<?php

declare(strict_types=1);

namespace App\Services\CartOptimization;

use App\Models\CartItem;
use App\Services\CartOptimization\DTOs\ScoredAlternative;

final class ExplanationGenerator
{
    /**
     * Generate a human-readable explanation for why an alternative is recommended.
     */
    public function generate(CartItem $originalItem, ?ScoredAlternative $recommended): string
    {
        if ($recommended === null) {
            return 'No better alternatives found. Current selection is optimal.';
        }

        $parts = [];
        $originalDp = $originalItem->distributorProduct;

        // Match type explanation
        $matchExplanation = $this->getMatchTypeExplanation($recommended->matchType);
        if ($matchExplanation !== null) {
            $parts[] = $matchExplanation;
        }

        // Price explanation
        if ($recommended->priceDifference < -1) {
            $savings = abs($recommended->priceDifference);
            $parts[] = sprintf('Save $%.2f per unit', $savings);
        } elseif ($recommended->priceDifference > 1) {
            $extra = $recommended->priceDifference;
            $parts[] = sprintf('$%.2f more per unit', $extra);
        }

        // Delivery explanation
        if ($recommended->deliveryDaysDifference < 0) {
            $days = abs($recommended->deliveryDaysDifference);
            $parts[] = sprintf('%d day%s faster delivery', $days, $days === 1 ? '' : 's');
        } elseif ($recommended->deliveryDaysDifference > 0) {
            $days = $recommended->deliveryDaysDifference;
            $parts[] = sprintf('%d day%s slower delivery', $days, $days === 1 ? '' : 's');
        }

        // Stock status explanation
        $stockExplanation = $this->getStockExplanation(
            $originalDp->stock_status,
            $recommended->distributorProduct->stock_status
        );
        if ($stockExplanation !== null) {
            $parts[] = $stockExplanation;
        }

        // Distributor change
        if ($originalDp->distributor_id !== $recommended->distributorProduct->distributor_id) {
            $parts[] = sprintf(
                'from %s',
                $recommended->distributorProduct->distributor->name
            );
        }

        if (empty($parts)) {
            return 'Recommended based on overall optimization score.';
        }

        return implode('. ', $parts).'.';
    }

    /**
     * Generate explanation when no alternatives are available.
     */
    public function generateNoAlternatives(CartItem $originalItem): string
    {
        return sprintf(
            'No alternatives available for %s.',
            $originalItem->distributorProduct->product->name
        );
    }

    private function getMatchTypeExplanation(string $matchType): ?string
    {
        return match ($matchType) {
            'exact' => null,
            'same_product' => 'Same product from a different distributor',
            'same_brand' => 'Same brand alternative',
            'similar_item' => 'Similar item from a different brand',
            default => null,
        };
    }

    private function getStockExplanation(string $originalStatus, string $alternativeStatus): ?string
    {
        // Better stock status
        if ($originalStatus === 'backordered' && $alternativeStatus === 'in_stock') {
            return 'In stock (vs backordered)';
        }

        if ($originalStatus === 'low_stock' && $alternativeStatus === 'in_stock') {
            return 'Better stock availability';
        }

        // Worse stock status (still might be recommended due to other factors)
        if ($originalStatus === 'in_stock' && $alternativeStatus === 'backordered') {
            return 'Note: Item is backordered';
        }

        return null;
    }
}
