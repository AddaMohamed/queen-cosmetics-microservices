<?php

use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReviewController;
use Illuminate\Support\Facades\Route;

// 18 chiffres au plus : au-delà, l'entier PHP déborde
Route::pattern('product', '[0-9]{1,18}');
Route::pattern('review', '[0-9]{1,18}');

// Public. Pas de limite ici : derrière la Gateway, tous les visiteurs auraient la même IP.
Route::get('/products/{product}/reviews', [ReviewController::class, 'index']);

Route::middleware(['role:client', 'throttle:api'])->group(function () {
    Route::post('/products/{product}/reviews', [ReviewController::class, 'store']);
    Route::get('/products/{product}/reviews/mine', [ReviewController::class, 'mine']);
    Route::delete('/products/{product}/reviews/mine', [ReviewController::class, 'destroyMine']);
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:5,1,reports');
});

Route::middleware(['role:admin', 'throttle:api'])->prefix('admin')->group(function () {
    Route::get('/reports', [ReportController::class, 'adminIndex']);
    Route::get('/reviews', [ReviewController::class, 'adminIndex']);
    Route::patch('/reviews/{review}', [ReviewController::class, 'adminUpdate']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'adminDestroy']);
});
