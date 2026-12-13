<?php

namespace App\Http\Controllers\Api;

use App\Models\Pack;
use App\Models\PackItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Routes /internal/* : ghir les services kayst3mlouhom (X-Service-Token), machi l'client.
class InternalController
{
    // GET /internal/packs?ids=1,2 : kayst3mlha commandes. 7ta les packs désactivés kayrj3ou (est_actif=false)
    public function packs(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->values();

        return response()->json(Pack::with('items')->whereIn('id', $ids)->orderBy('id')->get()->map(fn (Pack $p) => [
            'id'         => $p->id,
            'nom'        => $p->nom,
            'prix_promo' => $p->prix_promo,
            'est_actif'  => $p->est_actif,
            'image'      => $p->image,
            'produits'   => $p->items->map(fn (PackItem $i) => ['produit_id' => $i->produit_id, 'quantite' => $i->quantite]),
        ]));
    }
}
