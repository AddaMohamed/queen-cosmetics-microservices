<?php

use App\Http\Controllers\Api\InternalController;
use App\Http\Controllers\SanteController;
use Illuminate\Support\Facades\Route;

// Santé du service (Docker, Gateway). Non exposé par la Gateway.
Route::get('/health', SanteController::class);

// Routes /internal/* : appelées par les autres services avec X-Service-Token (voir contracts/).
Route::prefix('internal')->middleware('service.token')->group(function () {
    // Commandes : bach y3ref taman w l'mo7tawa dyal koul pack
    Route::get('/packs', [InternalController::class, 'packs']);
});
