<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController
{
    public function index(Request $request): JsonResponse
    {
        $q = Product::forShop();

        if ($cat = $request->string('category')->trim()->value()) {
            $q->where('categorie', $cat);
        }
        if ($s = $request->string('search')->trim()->limit(60, '')->value()) {
            // ilike : la recherche ignorait déjà la casse sous MySQL
            $q->where('nom', 'ilike', '%'.addcslashes($s, '%_\\').'%');
        }

        return $this->liste($q->get(), $request);
    }

    public function show(Request $request, int $product): JsonResponse
    {
        $p = Product::with(['variants', 'images'])->find($product) ?? abort(404, 'Élément introuvable.');
        $p->loves_count = $p->nb_favoris;

        return response()->json((new ProductResource($p))->resolve($request));
    }

    public function suggestions(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->take(30)->values();
        $cart = Product::whereIn('id', $ids)->get(['sous_categorie', 'categorie']);

        // Les mieux notés d'abord (puis les plus d'avis, puis les plus récents) ; 6 par défaut, ?limit=7 permet de savoir s'il en reste
        $max  = min(12, max(1, (int) $request->query('limit', 6)));
        $find = fn (string $column) => Product::query()
            ->whereIn($column, $cart->pluck($column)->filter()->unique()->values())
            ->whereNotIn('id', $ids)
            ->where('quantite_stock', '>', 0)
            ->orderByDesc('note_moyenne')->orderByDesc('nb_avis')->orderByDesc('id')
            ->limit($max)
            ->get();

        $products = $find('sous_categorie');

        return $this->liste($products->isNotEmpty() ? $products : $find('categorie'), $request);
    }

    public function categories(): JsonResponse
    {
        return response()->json(
            Product::query()->whereNotNull('categorie')->where('categorie', '<>', '')
                ->distinct()->orderBy('categorie')->pluck('categorie')
        );
    }

    /** Liste JSON sans clé « data », comme aujourd'hui */
    private function liste(Collection $products, Request $request): JsonResponse
    {
        return response()->json(ProductResource::collection($products)->resolve($request));
    }
}
