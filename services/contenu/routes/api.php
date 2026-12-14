<?php

use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\TopBarController;
use Illuminate\Support\Facades\Route;

// Routes publiques /api/* (mêmes URL que le projet actuel, voir contracts/openapi/contenu.yaml).

/* ── Lecture publique (vitrine) ───────────────────── */
Route::get('/advertisements', [AdvertisementController::class, 'index']);
Route::get('/top-bars', [TopBarController::class, 'index']);
Route::get('/service-links', [TopBarController::class, 'serviceLinks']);
Route::get('/theme', [ThemeController::class, 'show']);
Route::get('/home', [HomeController::class, 'show']);

/* ── Modification : admin seulement ───────────────── */
Route::middleware('role:admin')->prefix('admin')->group(function () {
    Route::post('/advertisements', [AdvertisementController::class, 'store'])->middleware('throttle:uploads');
    Route::post('/advertisements/{advertisement}', [AdvertisementController::class, 'update'])->whereNumber('advertisement');
    Route::delete('/advertisements/{advertisement}', [AdvertisementController::class, 'destroy'])->whereNumber('advertisement');

    Route::get('/top-bars', [TopBarController::class, 'adminIndex']);
    Route::post('/usps', [TopBarController::class, 'uspStore']);
    Route::put('/usps/{usp}', [TopBarController::class, 'uspUpdate'])->whereNumber('usp');
    Route::delete('/usps/{usp}', [TopBarController::class, 'uspDestroy'])->whereNumber('usp');
    Route::post('/promos', [TopBarController::class, 'promoStore']);
    Route::put('/promos/{promo}', [TopBarController::class, 'promoUpdate'])->whereNumber('promo');
    Route::delete('/promos/{promo}', [TopBarController::class, 'promoDestroy'])->whereNumber('promo');
    Route::put('/header', [TopBarController::class, 'headerUpdate']);
    Route::put('/service-links', [TopBarController::class, 'serviceLinksUpdate']);

    Route::put('/theme', [ThemeController::class, 'update']);
    Route::delete('/theme', [ThemeController::class, 'reset']);
    Route::post('/theme/logo', [ThemeController::class, 'logoStore'])->middleware('throttle:uploads');
    Route::delete('/theme/logo', [ThemeController::class, 'logoDestroy']);

    Route::put('/home', [HomeController::class, 'update']);
    Route::delete('/home', [HomeController::class, 'reset']);
});
