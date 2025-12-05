<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\Scoring;

use App\Models\DistributorProduct;
use App\Models\ProductAlternative;
use App\Services\CartOptimization\DTOs\ScoredAlternative;

interface ScoringEngineInterface
{
    /**
     * Score an alternative against the original item.
     *
     * @param  array{price: float, delivery: float, stock: float, match: float}  $weights
     */
    public function score(
        DistributorProduct $original,
        DistributorProduct $alternative,
        array $weights,
        ?ProductAlternative $productAlternative = null
    ): ScoredAlternative;
}
