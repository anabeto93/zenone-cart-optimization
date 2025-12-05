<?php

declare(strict_types=1);

namespace App\Services\CartOptimization\DTOs;

use App\Services\CartOptimization\Scoring\OptimizationMode;

final readonly class OptimizationRequest
{
    public function __construct(
        public OptimizationMode $mode = OptimizationMode::Balanced,
        public bool $includeSimilar = true,
        public ?array $customWeights = null,
    ) {}

    /**
     * @param  array{mode?: string, include_similar?: bool, weights?: array}  $data
     */
    public static function fromArray(array $data): self
    {
        $mode = OptimizationMode::Balanced;

        if (isset($data['mode'])) {
            $mode = OptimizationMode::tryFrom($data['mode']) ?? OptimizationMode::Balanced;
        }

        return new self(
            mode: $mode,
            includeSimilar: $data['include_similar'] ?? true,
            customWeights: $data['weights'] ?? null,
        );
    }

    /**
     * @return array{price: float, delivery: float, stock: float, match: float}
     */
    public function getWeights(): array
    {
        if ($this->customWeights !== null) {
            return [
                'price' => (float) ($this->customWeights['price'] ?? 0.35),
                'delivery' => (float) ($this->customWeights['delivery'] ?? 0.30),
                'stock' => (float) ($this->customWeights['stock'] ?? 0.20),
                'match' => (float) ($this->customWeights['match'] ?? 0.15),
            ];
        }

        return $this->mode->getWeights();
    }

    /**
     * @return array{mode: string, include_similar: bool, weights: array}
     */
    public function toArray(): array
    {
        return [
            'mode' => $this->mode->value,
            'include_similar' => $this->includeSimilar,
            'weights' => $this->getWeights(),
        ];
    }
}
