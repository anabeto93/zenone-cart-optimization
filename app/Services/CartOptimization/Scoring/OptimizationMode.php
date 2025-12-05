<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\Scoring;

enum OptimizationMode: string
{
    case BestValue = 'best_value';
    case Fastest = 'fastest';
    case Balanced = 'balanced';

    /**
     * @return array{price: float, delivery: float, stock: float, match: float}
     */
    public function getWeights(): array
    {
        return match ($this) {
            self::BestValue => [
                'price' => 0.60,
                'delivery' => 0.15,
                'stock' => 0.15,
                'match' => 0.10,
            ],
            self::Fastest => [
                'price' => 0.15,
                'delivery' => 0.60,
                'stock' => 0.15,
                'match' => 0.10,
            ],
            self::Balanced => [
                'price' => 0.35,
                'delivery' => 0.30,
                'stock' => 0.20,
                'match' => 0.15,
            ],
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::BestValue => 'Best Value',
            self::Fastest => 'Fastest Delivery',
            self::Balanced => 'Balanced',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::BestValue => 'Prioritizes cost savings over delivery speed',
            self::Fastest => 'Prioritizes fastest delivery over cost',
            self::Balanced => 'Balances cost and delivery time equally',
        };
    }
}
