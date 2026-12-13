<?php

use App\Http\Controllers\Api\InternalController;
use Illuminate\Support\Facades\Route;

// _modele khasso y7ml had l'fichier b préfixe "internal" w middleware dyal X-Service-Token.
// La Gateway ma katkhllich l'client ywsl l /internal/*.
Route::get('/products', [InternalController::class, 'products']);
Route::get('/stats', [InternalController::class, 'stats']);
