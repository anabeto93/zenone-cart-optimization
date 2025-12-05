<?php

declare(strict_types=1);

namespace App\Services\CartOptimization;

use App\DTOs\ApiResponse;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\CartOptimization\DTOs\ItemOptimization;
use App\Services\CartOptimization\DTOs\OptimizationRequest;
use App\Services\CartOptimization\DTOs\OptimizationResultData;
use App\Services\CartOptimization\DTOs\ScoredAlternative;
use Illuminate\Support\Collection;
use Throwable;

final class CartOptimizationService
{
    public function __construct(
        private AlternativeResolver $alternativeResolver,
        private ExplanationGenerator $explanationGenerator,
    ) {}

    /**
     * Optimize a shopping cart based on the given request parameters.
     */
    public function optimize(Cart $cart, OptimizationRequest $request): ApiResponse
    {
        try {
            // Load cart with items and their relationships
            $cart->load([
                'items.distributorProduct.product',
                'items.distributorProduct.distributor',
            ]);

            if ($cart->items->isEmpty()) {
                return ApiResponse::fail(
                    message: 'Cart is empty. Nothing to optimize.',
                    statusCode: 422
                );
            }

            // Process each cart item
            $itemOptimizations = $this->processCartItems($cart->items, $request);

            // Calculate totals
            $originalTotal = $this->calculateOriginalTotal($cart->items);
            $optimizedTotal = $this->calculateOptimizedTotal($cart->items, $itemOptimizations);

            // Build result data
            $resultData = new OptimizationResultData(
                cart: $cart,
                request: $request,
                itemOptimizations: $itemOptimizations,
                originalTotal: $originalTotal,
                optimizedTotal: $optimizedTotal,
            );

            return ApiResponse::success(
                message: $resultData->hasOptimizations()
                    ? sprintf('Found optimizations with potential savings of $%.2f', $resultData->getTotalSavings())
                    : 'No optimizations found. Your cart is already optimized.',
                data: $resultData->toArray()
            );

        } catch (Throwable $e) {
            return ApiResponse::error(
                message: 'Failed to optimize cart: '.$e->getMessage(),
                statusCode: 500
            );
        }
    }

    /**
     * Process all cart items and find optimizations.
     *
     * @param  Collection<int, CartItem>  $items
     * @return Collection<int, ItemOptimization>
     */
    private function processCartItems(Collection $items, OptimizationRequest $request): Collection
    {
        return $items->map(function (CartItem $item) use ($request) {
            return $this->processCartItem($item, $request);
        });
    }

    /**
     * Process a single cart item and find the best alternative.
     */
    private function processCartItem(CartItem $item, OptimizationRequest $request): ItemOptimization
    {
        // Get all alternatives
        $alternatives = $this->alternativeResolver->resolve($item, $request);

        // Find the best recommendation
        $recommended = $this->findBestRecommendation($item, $alternatives);

        // Generate explanation
        $explanation = $recommended !== null
            ? $this->explanationGenerator->generate($item, $recommended)
            : $this->explanationGenerator->generateNoAlternatives($item);

        // Determine if there's a meaningful optimization
        $hasOptimization = $this->hasWorthwhileOptimization($item, $recommended);

        return new ItemOptimization(
            originalItem: $item,
            recommendedAlternative: $hasOptimization ? $recommended : null,
            alternatives: $alternatives,
            explanation: $explanation,
            hasOptimization: $hasOptimization,
        );
    }

    /**
     * Find the best recommendation from alternatives.
     *
     * @param  Collection<int, ScoredAlternative>  $alternatives
     */
    private function findBestRecommendation(CartItem $item, Collection $alternatives): ?ScoredAlternative
    {
        if ($alternatives->isEmpty()) {
            return null;
        }

        // Get the top-scored alternative that isn't the same distributor product
        $originalDpId = $item->distributorProduct->id;

        return $alternatives
            ->filter(fn (ScoredAlternative $alt) => $alt->distributorProduct->id !== $originalDpId)
            ->first();
    }

    /**
     * Determine if the recommendation is worth showing to the user.
     */
    private function hasWorthwhileOptimization(CartItem $item, ?ScoredAlternative $recommended): bool
    {
        if ($recommended === null) {
            return false;
        }

        // Same product - not an optimization
        if ($item->distributorProduct->id === $recommended->distributorProduct->id) {
            return false;
        }

        // Must offer either savings, faster delivery, or better stock
        $hasSavings = $recommended->priceDifference < -0.50;
        $hasFasterDelivery = $recommended->deliveryDaysDifference < 0;
        $hasBetterStock = $this->hasBetterStockStatus(
            $item->distributorProduct->stock_status,
            $recommended->distributorProduct->stock_status
        );

        return $hasSavings || $hasFasterDelivery || $hasBetterStock;
    }

    private function hasBetterStockStatus(string $original, string $alternative): bool
    {
        $statusRank = [
            'in_stock' => 4,
            'low_stock' => 3,
            'backordered' => 2,
            'out_of_stock' => 1,
        ];

        return ($statusRank[$alternative] ?? 0) > ($statusRank[$original] ?? 0);
    }

    /**
     * Calculate original cart total.
     *
     * @param  Collection<int, CartItem>  $items
     */
    private function calculateOriginalTotal(Collection $items): float
    {
        return $items->sum(fn (CartItem $item) => $item->getSubtotal());
    }

    /**
     * Calculate optimized cart total using recommended alternatives.
     *
     * @param  Collection<int, CartItem>  $items
     * @param  Collection<int, ItemOptimization>  $optimizations
     */
    private function calculateOptimizedTotal(Collection $items, Collection $optimizations): float
    {
        $total = 0;

        foreach ($items as $index => $item) {
            $optimization = $optimizations->get($index);

            if ($optimization !== null && $optimization->hasOptimization && $optimization->recommendedAlternative !== null) {
                $altPrice = (float) $optimization->recommendedAlternative->distributorProduct->price;
                $total += $altPrice * $item->quantity;
            } else {
                $total += $item->getSubtotal();
            }
        }

        return $total;
    }
}
