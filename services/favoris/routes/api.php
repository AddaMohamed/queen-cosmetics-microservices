<?php

use App\Http\Controllers\Api\FavoriteController;
use Illuminate\Support\Facades\Route;

Route::middleware(['role:client', 'throttle:api'])->group(function () {
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::get('/favorites/products', [FavoriteController::class, 'products']);
    // 18 chiffres au plus : au-delà, l'entier PHP déborde
    Route::post('/products/{product}/favorite', [FavoriteController::class, 'toggle'])->where('product', '[0-9]{1,18}');
});
