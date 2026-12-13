<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// À charger sans préfixe automatique (apiPrefix: '')
// Les routes dyal catalogue. Koulhom publiques (bla connexion).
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
});
