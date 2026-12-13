<?php

use App\Http\Controllers\SanteController;
use Illuminate\Support\Facades\Route;

// Santé du service (Docker). Non exposé par la Gateway.
Route::get('/health', SanteController::class);

// finances n'offre aucune route /internal/* : les autres services ne l'appellent pas (voir contracts/openapi/finances.yaml).
