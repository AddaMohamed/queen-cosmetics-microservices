<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Routes /internal/* : ghir les services kayst3mlouhom (X-Service-Token), machi l'client.
class InternalController
{
    // GET /internal/products?ids=1,2 : favoris, avis, packs, commandes, contenu
    public function products(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->values();

        // withTrashed : li f corbeille kayrj3ou b supprime=true
        return response()->json(
            Product::withTrashed()->with('variants')->whereIn('id', $ids)->orderBy('id')->get()->map(fn (Product $p) => [
                'id'             => $p->id,
                'nom'            => $p->nom,
                'marque'         => $p->marque,
                'categorie'      => $p->categorie,
                'sous_categorie' => $p->sous_categorie,
                'image'          => $p->image,
                'prix'           => $p->prix,          // taman 9bel promo
                'promotion'      => $p->promotion,     // % li khasso yttbbe9
                'quantite_stock' => $p->quantite_stock,
                'supprime'       => $p->trashed(),
                'note_moyenne'   => $p->note_moyenne,
                'nb_avis'        => $p->nb_avis,
                'variantes'      => $p->variants->map(fn (ProductVariant $v) => [
                    'id'              => $v->id,
                    'couleur'         => $v->couleur,
                    'taille'          => $v->taille,
                    'volume_ml'       => $v->volume_ml,
                    'poids_g'         => $v->poids_g,
                    'quantite_pieces' => $v->quantite_pieces,
                    'prix'            => $v->prix,     // null = taman dyal produit
                    'quantite_stock'  => $v->quantite_stock,
                ]),
            ])
        );
    }

    // GET /internal/stats : finances (dashboard)
    public function stats(): JsonResponse
    {
        return response()->json(Product::stats());
    }
}
