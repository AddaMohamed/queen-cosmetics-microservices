<?php

use App\Http\Controllers\Api\InternalController;
use App\Http\Controllers\SanteController;
use Illuminate\Support\Facades\Route;

// Santé du service (Docker, Gateway). Non exposé par la Gateway.
Route::get('/health', SanteController::class);

// Routes /internal/* : appelées par les autres services avec X-Service-Token (voir contracts/).
Route::prefix('internal')->middleware('service.token')->group(function () {
    Route::get('/users/commandes', [InternalController::class, 'users']);
    Route::get('/users/{id}/commandes-en-cours', [InternalController::class, 'pending'])->whereNumber('id');
    Route::get('/products/commandes', [InternalController::class, 'products']);
    Route::get('/stats', [InternalController::class, 'stats']);
});
