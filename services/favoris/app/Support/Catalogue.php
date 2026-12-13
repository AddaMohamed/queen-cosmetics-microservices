<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * GET /internal/products du catalogue (délai 3 s, sinon 503).
 * Tant que CATALOGUE_URL est vide ET que APP_ENV=local, les produits sont simulés.
 */
class Catalogue
{
    /** Produits visibles en boutique (ni inconnus, ni en corbeille). */
    public static function products(array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $url = (string) config('services.catalogue.url');

        if ($url === '' && app()->environment('local')) {
            return array_map(fn ($id) => [
                'id' => $id, 'nom' => "Produit {$id} (simulé)", 'prix' => 0, 'promotion' => 0, 'quantite_stock' => 1,
            ], $ids);
        }

        try {
            $products = Http::baseUrl($url)->timeout(3)->acceptJson()
                ->withHeaders(['X-Service-Token' => (string) config('services.internal_token')])
                ->get('/internal/products', ['ids' => implode(',', $ids)])->throw()->json();
        } catch (Throwable $e) {
            report($e);
            abort(503, 'Service momentanément indisponible. Réessayez dans un instant.');
        }

        return array_values(array_filter($products, fn ($p) => ! ($p['supprime'] ?? false)));
    }

    /** Forme attendue par la carte produit du frontend (mêmes champs que la boutique). */
    public static function card(array $p): array
    {
        $promo = (int) ($p['promotion'] ?? 0);
        $price = (float) $p['prix'];
        $image = $p['image'] ?? null;

        return [
            'id'             => $p['id'],
            'name'           => $p['nom'],
            'brand'          => $p['marque'] ?? null,
            'category'       => $p['categorie'] ?? null,
            'price'          => $promo > 0 ? round($price * (100 - $promo) / 100, 2) : $price,
            'original_price' => $price,
            'promo'          => $promo,
            // absents du contrat catalogue pour l'instant (voir contracts/openapi/favoris.yaml)
            'rating'         => round((float) ($p['note_moyenne'] ?? 0), 1),
            'rating_count'   => (int) ($p['nb_avis'] ?? 0),
            'stock'          => (int) $p['quantite_stock'],
            'in_stock'       => $p['quantite_stock'] > 0,
            'image_url'      => $image ? rtrim(config('app.url'), '/').'/images/'.$image : null,
        ];
    }
}
