<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\PackRequest;
use App\Http\Resources\PackResource;
use App\Models\Pack;
use App\Support\Catalogue;
use App\Support\Medias;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PackController
{
    // GET /api/packs : ghir les packs actifs
    public function index(Request $request): JsonResponse
    {
        return $this->liste(Pack::with('items')->where('est_actif', true)->orderByDesc('id')->get(), $request);
    }

    // GET /api/packs/{id} : 404 ila kan désactivé
    public function show(Request $request, int $pack): JsonResponse
    {
        $p = Pack::with('items')->where('est_actif', true)->find($pack) ?? abort(404, 'Élément introuvable.');

        return response()->json((new PackResource($p, Catalogue::products($p->items->pluck('produit_id')->all())))->resolve($request));
    }

    // GET /api/manage/packs : kolchi, 7ta li désactivés
    public function manageIndex(Request $request): JsonResponse
    {
        return $this->liste(Pack::with('items')->orderByDesc('id')->get(), $request);
    }

    // POST /api/manage/packs
    public function store(PackRequest $request): JsonResponse
    {
        // Tswira katmchi l medias 9bel transaction (ma nkhlliwch l'base tsna appel réseau)
        $image = Medias::store($request->file('image'), $request->input('nom'));

        $pack = DB::transaction(function () use ($request, $image) {
            $pack = Pack::create($this->fields($request) + ['image' => $image]);
            $pack->syncItems($this->quantities($request));

            return $pack;
        });

        return response()->json(['message' => "Pack « {$pack->nom} » créé.", 'id' => $pack->id], 201);
    }

    // POST /api/manage/packs/{id} (POST hit formulaire fih image)
    public function update(PackRequest $request, int $pack): JsonResponse
    {
        $p = Pack::find($pack) ?? abort(404, 'Élément introuvable.');
        $image = Medias::store($request->file('image'), $request->input('nom'));

        DB::transaction(function () use ($request, $p, $image) {
            // Image jdida ghir ila tsiftat, sinon kanbqaw 3la l'9dima
            $p->update($this->fields($request) + ($image ? ['image' => $image] : []));
            $p->syncItems($this->quantities($request));
        });

        return response()->json(['message' => "Pack « {$p->nom} » mis à jour."]);
    }

    // DELETE /api/manage/packs/{id} : les produits dyalo f pack_produit kaymchiw m3ah (cascade)
    public function destroy(int $pack): JsonResponse
    {
        $p = Pack::find($pack) ?? abort(404, 'Élément introuvable.');
        $p->delete();

        return response()->json(['message' => "Pack « {$p->nom} » supprimé."]);
    }

    // Appel WA7D l catalogue l ga3 les packs, machi appel l koul pack
    private function liste(Collection $packs, Request $request): JsonResponse
    {
        $products = Catalogue::products($packs->flatMap->items->pluck('produit_id')->all());

        return response()->json($packs->map(fn (Pack $p) => (new PackResource($p, $products))->resolve($request)));
    }

    private function fields(PackRequest $request): array
    {
        return [
            'nom'           => $request->input('nom'),
            'description'   => $request->input('description'),
            'prix_promo'    => round((float) $request->input('prix_promo'), 2),
            'couleur_fond'  => $request->input('couleur_fond'),
            'couleur_texte' => $request->input('couleur_texte'),
            'texte_bouton'  => $request->input('texte_bouton'),
            'est_actif'     => $request->boolean('est_actif'),
        ];
    }

    /** @return array<int, int> produit_id => quantité */
    private function quantities(PackRequest $request): array
    {
        return collect($request->input('products'))->mapWithKeys(fn ($r) => [(int) $r['id'] => (int) $r['quantite']])->all();
    }
}
