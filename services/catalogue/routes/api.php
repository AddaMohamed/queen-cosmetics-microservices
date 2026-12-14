<?php

use App\Http\Controllers\Api\ManageProductController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// 18 chiffres au plus : au-delà, l'entier PHP déborde (500 au lieu de 404)
Route::pattern('product', '[0-9]{1,18}');
Route::pattern('id', '[0-9]{1,18}');

// Les routes dyal catalogue : boutique (publiques) w back-office (manage).
// Laravel (_modele) kayzid /api l koul lien bo7do
// throttle:120,1 : 120 requête f d9i9a kmaximum, bach ma yt3amrch l'server
Route::middleware('throttle:120,1')->group(function () {
    // Liste dyal les produits (m3a filtres category w search)
    Route::get('/products', [ProductController::class, 'index']);
    // Produits li n9tarhohom 3la client 3la 7sab l'panier dyalo
    Route::get('/products/suggestions', [ProductController::class, 'suggestions']);
    // Fiche dyal produit wa7d. l'id khasso ykoun raqm (pattern f l'fou9), sinon 404
    Route::get('/products/{product}', [ProductController::class, 'show']);
    // Ga3 les catégories li kaynin
    Route::get('/categories', [ProductController::class, 'categories']);

    // Back-office. middleware('role:...') jay mn _modele : kay9ra X-User-Role li kayzid la Gateway.
    // Admin kaychouf ghir la liste ; l'ktaba ghir l responsable_produits.
    Route::get('/manage/products', [ManageProductController::class, 'index'])->middleware('role:responsable_produits,admin');

    // 30 requête f d9i9a l les uploads (compteur bo7dou b smiya "uploads")
    Route::middleware(['role:responsable_produits', 'throttle:30,1,uploads'])->group(function () {
        Route::post('/manage/products', [ManageProductController::class, 'store']);
        Route::post('/manage/products/{product}', [ManageProductController::class, 'update']);
        Route::delete('/manage/products/{product}', [ManageProductController::class, 'destroy']);
        Route::post('/manage/products/{id}/restore', [ManageProductController::class, 'restore']);
        Route::delete('/manage/products/{id}/force', [ManageProductController::class, 'forceDestroy']);
    });
});
