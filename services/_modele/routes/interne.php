<?php

use App\Http\Controllers\SanteController;
use Illuminate\Support\Facades\Route;

// Santé du service (Docker, Gateway). Non exposé par la Gateway.
Route::get('/health', SanteController::class);

// Routes /internal/* : appelées par les autres services avec X-Service-Token (voir contracts/).
Route::prefix('internal')->middleware('service.token')->group(function () {
    // EXEMPLE — à supprimer après la copie.
    Route::get('/exemple', fn () => response()->json(['service' => config('evenements.service')]));
});
