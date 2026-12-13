<?php

use App\Http\Controllers\ExempleController;
use Illuminate\Support\Facades\Route;

/*
 * Routes publiques /api/* (même URL que le projet actuel, voir contracts/openapi/<service>.yaml).
 *
 *   Route::middleware('role')->...                       utilisateur connecté (n'importe quel rôle)
 *   Route::middleware('role:admin,responsable_produits')  rôles précis
 */

// EXEMPLE — à supprimer après la copie (avec ExempleController, ExempleRequest et ExempleTest).
Route::post('/exemple', [ExempleController::class, 'store'])->middleware('role:admin');
