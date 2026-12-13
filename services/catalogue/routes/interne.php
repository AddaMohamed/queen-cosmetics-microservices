<?php

use App\Http\Controllers\Api\InternalController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\SanteController;
use Illuminate\Support\Facades\Route;

// Santé du service (Docker, Gateway). Non exposé par la Gateway.
Route::get('/health', SanteController::class);

// Routes /internal/* : appelées par les autres services avec X-Service-Token (voir contracts/).
Route::prefix('internal')->middleware('service.token')->group(function () {
    Route::get('/products', [InternalController::class, 'products']);
    Route::get('/stats', [InternalController::class, 'stats']);

    // Commandes (B6) : réserver, confirmer, libérer le stock
    Route::post('/stock/reservations', [ReservationController::class, 'store']);
    Route::post('/stock/reservations/{reference}/confirm', [ReservationController::class, 'confirm'])->whereUuid('reference');
    Route::delete('/stock/reservations/{reference}', [ReservationController::class, 'destroy'])->whereUuid('reference');
});
