<?php

use App\Http\Controllers\ImageController;
use App\Services\Images;
use Illuminate\Support\Facades\Route;

// Public : la Gateway route /images/* vers ce service.
Route::get('/images/{fichier}', [ImageController::class, 'show'])->where('fichier', Images::MOTIF);
