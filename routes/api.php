<?php

use App\Http\Controllers\Api\V1\OptimizeCartController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Cart Optimization API (v1)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {
    Route::post('/carts/{cart}/optimize', [OptimizeCartController::class, 'optimize'])
        ->name('api.v1.carts.optimize');
});
