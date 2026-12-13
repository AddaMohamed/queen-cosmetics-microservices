<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// À charger sans préfixe automatique (apiPrefix: '')
Route::prefix('api')->middleware('throttle:120,1')->group(function () {
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/suggestions', [ProductController::class, 'suggestions']);
    Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product');
    Route::get('/categories', [ProductController::class, 'categories']);
});
