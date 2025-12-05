<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\OptimizeCartRequest;
use App\Models\Cart;
use App\Services\CartOptimization\CartOptimizationService;
use App\Services\CartOptimization\DTOs\OptimizationRequest;
use App\Services\CartOptimization\Scoring\OptimizationMode;
use Illuminate\Http\JsonResponse;

final class OptimizeCartController extends Controller
{
    public function __construct(
        private CartOptimizationService $optimizationService,
    ) {}

    /**
     * Optimize a shopping cart based on the given parameters.
     */
    public function optimize(OptimizeCartRequest $request, Cart $cart): JsonResponse
    {
        $optimizationRequest = new OptimizationRequest(
            mode: $request->has('mode')
                ? OptimizationMode::from($request->input('mode'))
                : OptimizationMode::Balanced,
            includeSimilar: $request->boolean('include_similar', true),
            customWeights: $request->input('custom_weights'),
        );

        $result = $this->optimizationService->optimize($cart, $optimizationRequest);

        return response()->json($result, $result->statusCode);
    }
}
