<?php

declare(strict_types=1);

namespace App\Services\CartOptimization;

use App\Models\CartItem;
use App\Models\DistributorProduct;
use App\Models\ProductAlternative;
use App\Services\CartOptimization\DTOs\OptimizationRequest;
use App\Services\CartOptimization\DTOs\ScoredAlternative;
use App\Services\CartOptimization\Scoring\ScoringEngineInterface;
use Illuminate\Support\Collection;

final class AlternativeResolver
{
    public function __construct(
        private ScoringEngineInterface $scoringEngine,
    ) {}

    /**
     * Find and score all alternatives for a cart item.
     *
     * @return Collection<int, ScoredAlternative>
     */
    public function resolve(CartItem $cartItem, OptimizationRequest $request): Collection
    {
        $originalDp = $cartItem->distributorProduct;
        $productId = $originalDp->product_id;
        $weights = $request->getWeights();

        $alternatives = collect();

        // 1. Same product from different distributors
        $sameProductAlternatives = $this->getSameProductAlternatives($originalDp);
        foreach ($sameProductAlternatives as $alternative) {
            $alternatives->push(
                $this->scoringEngine->score($originalDp, $alternative, $weights)
            );
        }

        // 2. Same brand alternatives (from product_alternatives table)
        $sameBrandAlternatives = $this->getSameBrandAlternatives($productId);
        foreach ($sameBrandAlternatives as $altData) {
            $alternatives->push(
                $this->scoringEngine->score(
                    $originalDp,
                    $altData['distributor_product'],
                    $weights,
                    $altData['product_alternative']
                )
            );
        }

        // 3. Similar item alternatives (if enabled)
        if ($request->includeSimilar) {
            $similarAlternatives = $this->getSimilarAlternatives($productId);
            foreach ($similarAlternatives as $altData) {
                $alternatives->push(
                    $this->scoringEngine->score(
                        $originalDp,
                        $altData['distributor_product'],
                        $weights,
                        $altData['product_alternative']
                    )
                );
            }
        }

        // Filter out unavailable alternatives and sort by score
        return $alternatives
            ->filter(fn (ScoredAlternative $alt) => $alt->distributorProduct->is_available)
            ->filter(fn (ScoredAlternative $alt) => in_array($alt->distributorProduct->stock_status, ['in_stock', 'low_stock', 'backordered'], true))
            ->sortByDesc(fn (ScoredAlternative $alt) => $alt->totalScore)
            ->values();
    }

    /**
     * Get the same product from different distributors.
     *
     * @return Collection<int, DistributorProduct>
     */
    private function getSameProductAlternatives(DistributorProduct $original): Collection
    {
        return DistributorProduct::query()
            ->with(['product', 'distributor'])
            ->where('product_id', $original->product_id)
            ->where('id', '!=', $original->id)
            ->where('is_available', true)
            ->get();
    }

    /**
     * Get same brand alternatives with their distributor products.
     *
     * @return Collection<int, array{product_alternative: ProductAlternative, distributor_product: DistributorProduct}>
     */
    private function getSameBrandAlternatives(int $productId): Collection
    {
        $productAlternatives = ProductAlternative::query()
            ->with(['alternativeProduct.distributorProducts.distributor', 'alternativeProduct'])
            ->where('product_id', $productId)
            ->where('match_type', ProductAlternative::MATCH_TYPE_SAME_BRAND)
            ->get();

        return $this->flattenToDistributorProducts($productAlternatives);
    }

    /**
     * Get similar item alternatives with their distributor products.
     *
     * @return Collection<int, array{product_alternative: ProductAlternative, distributor_product: DistributorProduct}>
     */
    private function getSimilarAlternatives(int $productId): Collection
    {
        $productAlternatives = ProductAlternative::query()
            ->with(['alternativeProduct.distributorProducts.distributor', 'alternativeProduct'])
            ->where('product_id', $productId)
            ->where('match_type', ProductAlternative::MATCH_TYPE_SIMILAR_ITEM)
            ->get();

        return $this->flattenToDistributorProducts($productAlternatives);
    }

    /**
     * Flatten product alternatives to distributor products with metadata.
     *
     * @param  Collection<int, ProductAlternative>  $productAlternatives
     * @return Collection<int, array{product_alternative: ProductAlternative, distributor_product: DistributorProduct}>
     */
    private function flattenToDistributorProducts(Collection $productAlternatives): Collection
    {
        $result = collect();

        foreach ($productAlternatives as $productAlternative) {
            $alternativeProduct = $productAlternative->alternativeProduct;

            if ($alternativeProduct === null) {
                continue;
            }

            foreach ($alternativeProduct->distributorProducts as $dp) {
                if (! $dp->is_available) {
                    continue;
                }

                $result->push([
                    'product_alternative' => $productAlternative,
                    'distributor_product' => $dp,
                ]);
            }
        }

        return $result;
    }
}
