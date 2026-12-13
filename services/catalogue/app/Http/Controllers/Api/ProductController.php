<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Controller : kayst9bel l'requête, kayjib data mn l'base, w kayrdd JSON.
class ProductController
{
    // GET /api/products : liste dyal la boutique
    public function index(Request $request): JsonResponse
    {
        // Nbdaw b requête fiha l'tartib (stock kayn l'awwal). Mazal ma tsiftatch l'base.
        $q = Product::forShop();

        // Ila client sift ?category=..., nkhlliw ghir had l'catégorie
        if ($cat = $request->string('category')->trim()->value()) {
            $q->where('categorie', $cat);
        }
        // Ila sift ?search=..., nqlbou f smiya. limit(60) : ma nqblouch texte twil bzaf.
        // ilike = ma kayfar9ch bin majuscule w minuscule.
        // addcslashes : bach % w _ ytkalkoulou 7rouf 3adiyin, machi jokers dyal SQL.
        if ($s = $request->string('search')->trim()->limit(60, '')->value()) {
            // ilike : la recherche ignorait déjà la casse sous MySQL
            $q->where('nom', 'ilike', '%'.addcslashes($s, '%_\\').'%');
        }

        // get() : daba 3ad katmchi la requête l'base
        return $this->liste($q->get(), $request);
    }

    // GET /api/products/{id} : fiche dyal produit
    public function show(Request $request, int $product): JsonResponse
    {
        // with() : njibou m3ah les variantes w les images f marra wa7da.
        // Ila ma lqinahch (wla f la corbeille), nrddou 404.
        $p = Product::with(['variants', 'images'])->find($product) ?? abort(404, 'Élément introuvable.');
        // Ch7al mn wa7d dar had l'produit f favoris (copie katjina mn service favoris)
        $p->loves_count = $p->nb_favoris;

        return response()->json((new ProductResource($p))->resolve($request));
    }

    // GET /api/products/suggestions?ids=1,2 : ids homa les produits li f panier
    public function suggestions(Request $request): JsonResponse
    {
        // N7wlou texte "1,2,abc" l liste dyal arqam : n7iydou dakchi ghalt w l'mkrrer, w nakhdou 30 max
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->take(30)->values();
        // Njibou catégorie w sous-catégorie dyal dakchi li f panier
        $cart = Product::whereIn('id', $ids)->get(['sous_categorie', 'categorie']);

        // Les mieux notés d'abord (puis les plus d'avis, puis les plus récents) ; 6 par défaut, ?limit=7 permet de savoir s'il en reste
        // limit : bin 1 w 12, w 6 ila ma tsifat walo
        $max  = min(12, max(1, (int) $request->query('limit', 6)));
        // Fonction sghira kat9lleb 3la produits b7al li f panier, 3la 7sab colonne li n3tiwha.
        // Bla li deja f panier, w ghir li kayn f stock, w l'mzyanin f note l'awwalin.
        $find = fn (string $column) => Product::query()
            ->whereIn($column, $cart->pluck($column)->filter()->unique()->values())
            ->whereNotIn('id', $ids)
            ->where('quantite_stock', '>', 0)
            ->orderByDesc('note_moyenne')->orderByDesc('nb_avis')->orderByDesc('id')
            ->limit($max)
            ->get();

        // L'awwal nqlbou f nafs sous-catégorie ; ila ma lqina walo, f nafs catégorie
        $products = $find('sous_categorie');

        return $this->liste($products->isNotEmpty() ? $products : $find('categorie'), $request);
    }

    // GET /api/categories : liste bla tikrar, mrtba b l'alphabet
    public function categories(): JsonResponse
    {
        return response()->json(
            Product::query()->whereNotNull('categorie')->where('categorie', '<>', '')
                ->distinct()->orderBy('categorie')->pluck('categorie')
        );
    }

    /** Liste JSON sans clé « data », comme aujourd'hui */
    // Fonction mshtarka : kat7wwel les produits l JSON
    private function liste(Collection $products, Request $request): JsonResponse
    {
        return response()->json(ProductResource::collection($products)->resolve($request));
    }
}
