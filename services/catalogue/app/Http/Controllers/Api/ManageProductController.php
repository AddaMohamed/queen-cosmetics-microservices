<?php

namespace App\Http\Controllers\Api;

use App\Evenements\Outbox;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\Commandes;
use App\Support\Medias;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Back-office dyal responsable produits : créer, modifier, corbeille, restaurer, msa7 b merra.
class ManageProductController
{
    // GET /api/manage/products : ga3 les produits (7ta li f corbeille) + catégories + stats
    public function index(Request $request): JsonResponse
    {
        $all = Product::withTrashed()->with(['variants', 'images'])->orderByDesc('id')->get();
        // Catégories w stats : ghir l'catalogue li ma mms7ouch
        $active = $all->reject->trashed();

        return response()->json([
            'products'   => ProductResource::collection($all)->resolve($request),
            'categories' => $active->pluck('categorie')->filter()->unique()->sort()->values(),
            'stats'      => Product::stats() + ['corbeille' => $all->count() - $active->count()],
        ]);
    }

    // POST /api/manage/products
    public function store(ProductRequest $request): JsonResponse
    {
        $this->checkGallery($request, 0);
        // Les images kaytsiftou l medias 9bel transaction (ma nkhlliwch l'base tsna appel réseau)
        [$image, $gallery] = $this->uploadImages($request, $request->input('nom'));

        $product = DB::transaction(function () use ($request, $image, $gallery) {
            $product = Product::create($this->fields($request) + ['image' => $image]);
            $this->syncExtras($product, $request, $gallery);
            Outbox::enregistrer('produit.modifie', ['produit_id' => $product->id, 'nom' => $product->nom]);

            return $product;
        });

        return $this->saved("Produit « {$product->nom} » ajouté au catalogue.", $product, $request, 201);
    }

    // POST /api/manage/products/{id} (POST hit formulaire fih images)
    public function update(ProductRequest $request, int $product): JsonResponse
    {
        $p = Product::find($product) ?? abort(404, 'Élément introuvable.');
        $this->checkGallery($request, $p->images()->whereNotIn('id', $request->input('remove_images', []))->count());
        [$image, $gallery] = $this->uploadImages($request, $request->input('nom'));

        DB::transaction(function () use ($request, $p, $image, $gallery) {
            // Image jdida ghir ila tsiftat, sinon kanbqaw 3la l'9dima
            // Ligne verrouillée et relue : une vente faite pendant la saisie ne doit pas être écrasée
            Product::whereKey($p->id)->lockForUpdate()->value('id');
            $p->refresh();
            $stock = ['quantite_stock' => $this->stock($request->input('stock'), $request->input('stock_initial'), $p->quantite_stock)];
            $p->update($stock + $this->fields($request) + ($image ? ['image' => $image] : []));
            $this->syncExtras($p, $request, $gallery);
            Outbox::enregistrer('produit.modifie', ['produit_id' => $p->id, 'nom' => $p->nom]);
        });

        return $this->saved("Produit « {$p->nom} » mis à jour.", $p, $request);
    }

    // DELETE /api/manage/products/{id} : corbeille (avis w favoris kaybqaw, donc ma kaytsift 7ta événement)
    public function destroy(int $product): JsonResponse
    {
        $p = Product::find($product) ?? abort(404, 'Élément introuvable.');
        $p->delete();

        return response()->json(['message' => "Produit « {$p->nom} » mis dans les supprimés."]);
    }

    // POST /api/manage/products/{id}/restore : njbdou mn corbeille
    public function restore(int $id): JsonResponse
    {
        $p = Product::onlyTrashed()->find($id) ?? abort(404, 'Élément introuvable.');
        $p->restore();

        return response()->json(['message' => "Produit « {$p->nom} » restauré."]);
    }

    // DELETE /api/manage/products/{id}/force : msa7 b merra, ghir mn corbeille w ila 3mmrou tcommanda
    public function forceDestroy(int $id): JsonResponse
    {
        $p = Product::onlyTrashed()->find($id) ?? abort(404, 'Élément introuvable.');

        if ($n = Commandes::countForProduct($p->id)) {
            return response()->json([
                'message' => "Suppression définitive impossible : « {$p->nom} » figure dans {$n} commande(s). Il reste dans les supprimés pour garder l'historique.",
            ], 409);
        }

        DB::transaction(function () use ($p) {
            $p->forceDelete();   // variantes et galerie partent avec (clés étrangères en cascade)
            Outbox::enregistrer('produit.supprime', ['produit_id' => $p->id]);   // packs, avis, favoris, contenu
        });

        return response()->json(['message' => "Produit « {$p->nom} » supprimé définitivement."]);
    }

    private function saved(string $message, Product $product, Request $request, int $status = 200): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'product' => (new ProductResource($product->fresh(['variants', 'images'])))->resolve($request),
        ], $status);
    }

    // Smiyat dyal formulaire (anglais/français) -> colonnes dyal l'base
    private function fields(ProductRequest $request): array
    {
        return [
            'nom'            => $request->input('nom'),
            'categorie'      => $request->input('categorie'),
            'sous_categorie' => $request->input('sous_categorie'),
            'marque'         => $request->input('marque'),
            'tranche_age'    => $request->input('tranche_age'),
            'details'        => $request->input('details'),
            'prix'           => round((float) $request->input('prix'), 2),
            'quantite_stock' => (int) $request->input('stock'),
            'promotion'      => (int) $request->input('promotion'),
        ];
    }

    // Le formulaire renvoie aussi le stock qu'il affichait : on n'applique que l'écart saisi
    private function stock(mixed $saisi, mixed $initial, int $actuel): int
    {
        return $initial === null ? (int) $saisi : max(0, $actuel + (int) $saisi - (int) $initial);
    }

    // Galerie maximum 10 : kan7sbou li ghadi yb9aw + li jdad
    private function checkGallery(ProductRequest $request, int $kept): void
    {
        if ($kept + count($request->file('gallery', [])) > ProductRequest::MAX_GALLERY) {
            throw ValidationException::withMessages(['gallery' => 'Galerie limitée à '.ProductRequest::MAX_GALLERY.' images.']);
        }
    }

    /** @return array{0: ?string, 1: list<string>} image principale, images de galerie */
    private function uploadImages(ProductRequest $request, string $name): array
    {
        return [
            Medias::store($request->file('image'), $name),
            array_values(array_map(fn ($file) => Medias::store($file, $name), $request->file('gallery', []))),
        ];
    }

    /** Galerie + variantes. Les variantes gardées conservent leur id. */
    private function syncExtras(Product $product, ProductRequest $request, array $gallery): void
    {
        $product->images()->whereIn('id', $request->input('remove_images', []))->delete();
        $order = (int) $product->images()->max('ordre_affichage');
        foreach ($gallery as $file) {
            $product->images()->create(['chemin_image' => $file, 'ordre_affichage' => ++$order]);
        }

        // Variantes li ma b9awch f formulaire kaytmss7ou
        $rows = $request->input('variants', []);
        $kept = array_filter(array_map(fn ($r) => (int) ($r['id'] ?? 0), $rows));
        $product->variants()->whereNotIn('id', $kept ?: [0])->delete();
        foreach ($rows as $r) {
            $values = [
                'couleur'         => $r['couleur'] ?? null,
                'taille'          => $r['taille'] ?? null,
                'volume_ml'       => $r['volume_ml'] ?? null,
                'poids_g'         => $r['poids_g'] ?? null,
                'quantite_pieces' => $r['quantite_pieces'] ?? null,
                'quantite_stock'  => (int) $r['stock'],
                'prix'            => isset($r['prix']) && $r['prix'] !== '' ? round((float) $r['prix'], 2) : null,
            ];
            $existing = ! empty($r['id']) ? $product->variants()->find((int) $r['id']) : null;   // jamais la variante d'un autre produit
            if ($existing) {
                $values['quantite_stock'] = $this->stock($r['stock'], $r['stock_initial'] ?? null, $existing->quantite_stock);
                $existing->update($values);
            } else {
                $product->variants()->create($values);
            }
        }
        $product->syncVariantStock();
    }
}
