<?php

use App\Http\Controllers\Api\PackController;
use Illuminate\Support\Facades\Route;

// Les routes dyal packs. Laravel kayzid /api l koul lien bo7do.
// throttle:120,1 : 120 requête f d9i9a kmaximum
Route::pattern('pack', '[0-9]{1,18}');

Route::middleware('throttle:120,1')->group(function () {
    Route::get('/packs', [PackController::class, 'index']);
    Route::get('/packs/{pack}', [PackController::class, 'show']);

    // Back-office : responsable_produits W admin (b7al l'projet l9dim)
    Route::middleware('role:responsable_produits,admin')->group(function () {
        Route::get('/manage/packs', [PackController::class, 'manageIndex']);
        Route::delete('/manage/packs/{pack}', [PackController::class, 'destroy']);

        // 30 requête f d9i9a l les uploads
        Route::middleware('throttle:30,1,uploads')->group(function () {
            Route::post('/manage/packs', [PackController::class, 'store']);
            Route::post('/manage/packs/{pack}', [PackController::class, 'update']);
        });
    });
});
