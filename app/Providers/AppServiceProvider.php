<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\CartOptimization\Scoring\ScoringEngineInterface;
use App\Services\CartOptimization\Scoring\WeightedScoringEngine;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ScoringEngineInterface::class, WeightedScoringEngine::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
