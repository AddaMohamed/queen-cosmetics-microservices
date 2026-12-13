<?php

use App\Http\Controllers\MediaInterneController;
use App\Http\Controllers\SanteController;
use App\Services\Images;
use Illuminate\Support\Facades\Route;

// Santé du service (Docker). Non exposé par la Gateway.
Route::get('/health', SanteController::class);

// Routes /internal/* : appelées par les autres services avec X-Service-Token (voir contracts/openapi/medias.yaml).
Route::prefix('internal')->middleware('service.token')->group(function () {
    Route::post('/medias', [MediaInterneController::class, 'store']);
    Route::delete('/medias/{fichier}', [MediaInterneController::class, 'destroy'])
        ->where('fichier', Images::MOTIF);
});
