<?php

use App\Http\Controllers\Api\ManageProductController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// À charger sans préfixe automatique (apiPrefix: '')
// Les routes dyal catalogue : boutique (publiques) w back-office (manage).
// prefix('api') : koul lien kaybda b /api
// throttle:120,1 : 120 requête f d9i9a kmaximum, bach ma yt3amrch l'server
Route::prefix('api')->middleware('throttle:120,1')->group(function () {
    // Liste dyal les produits (m3a filtres category w search)
    Route::get('/products', [ProductController::class, 'index']);
    // Produits li n9tarhohom 3la client 3la 7sab l'panier dyalo
    Route::get('/products/suggestions', [ProductController::class, 'suggestions']);
    // Fiche dyal produit wa7d. whereNumber : l'id khasso ykoun raqm, sinon 404
    Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product');
    // Ga3 les catégories li kaynin
    Route::get('/categories', [ProductController::class, 'categories']);

    // Back-office. middleware('role:...') jay mn _modele : kay9ra X-User-Role li kayzid la Gateway.
    // Admin kaychouf ghir la liste ; l'ktaba ghir l responsable_produits.
    Route::get('/manage/products', [ManageProductController::class, 'index'])->middleware('role:responsable_produits,admin');

    // 30 requête f d9i9a l les uploads (compteur bo7dou b smiya "uploads")
    Route::middleware(['role:responsable_produits', 'throttle:30,1,uploads'])->group(function () {
        Route::post('/manage/products', [ManageProductController::class, 'store']);
        Route::post('/manage/products/{product}', [ManageProductController::class, 'update'])->whereNumber('product');
        Route::delete('/manage/products/{product}', [ManageProductController::class, 'destroy'])->whereNumber('product');
        Route::post('/manage/products/{id}/restore', [ManageProductController::class, 'restore'])->whereNumber('id');
        Route::delete('/manage/products/{id}/force', [ManageProductController::class, 'forceDestroy'])->whereNumber('id');
    });
});
