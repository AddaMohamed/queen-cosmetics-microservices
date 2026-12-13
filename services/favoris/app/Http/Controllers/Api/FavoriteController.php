<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Catalogue;
use App\Support\Favorites;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($this->ids($request));
    }

    public function products(Request $request): JsonResponse
    {
        $cards = array_map(Catalogue::card(...), Catalogue::products($this->ids($request)));
        // comme la boutique : en stock d'abord, puis les plus récents
        usort($cards, fn ($a, $b) => [$b['in_stock'], $b['id']] <=> [$a['in_stock'], $a['id']]);

        return response()->json($cards);
    }

    public function toggle(Request $request, int $product): JsonResponse
    {
        abort_if(! Catalogue::products([$product]), 404);

        return response()->json(Favorites::toggle((int) $request->header('X-User-Id'), $product));
    }

    private function ids(Request $request): array
    {
        return DB::table('favoris')->where('utilisateur_id', (int) $request->header('X-User-Id'))
            ->orderBy('produit_id')->pluck('produit_id')->all();
    }
}
