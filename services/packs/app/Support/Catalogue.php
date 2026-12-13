<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

// Client dyal service catalogue : GET /internal/products?ids=1,2
class Catalogue
{
    /**
     * Les produits demandés, rangés par id. Un id absent = produit supprimé définitivement ou inconnu.
     *
     * @return array<int, array>
     */
    public static function products(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        // Ma kayn walo n9lbou 3lih : ma kan3aytouch l catalogue
        if (! $ids) {
            return [];
        }

        // URL khawya + APP_ENV=local : l'exemple dyal tableau 4
        if (! config('services.catalogue.url') && app()->environment('local')) {
            return array_intersect_key([1 => [
                'id' => 1, 'nom' => 'Rouge', 'marque' => 'Q', 'categorie' => 'Maquillage', 'sous_categorie' => 'Lèvres',
                'image' => 'rouge.jpg', 'prix' => 100, 'promotion' => 10, 'quantite_stock' => 5, 'supprime' => false,
                'note_moyenne' => 4.5, 'nb_avis' => 2, 'variantes' => [],
            ]], array_flip($ids));
        }

        try {
            $products = Http::baseUrl((string) config('services.catalogue.url'))->timeout(config('services.interne.delai'))->acceptJson()
                ->withHeaders(['X-Service-Token' => (string) config('services.interne.token')])
                ->get('/internal/products', ['ids' => implode(',', $ids)])->throw()->json();

            return is_array($products) ? array_column($products, null, 'id') : throw new RuntimeException('Réponse catalogue invalide.');
        } catch (Throwable $e) {
            // Catalogue tay7 wla bti2 : 503 b message wad7
            report($e);
            abort(503, 'Service momentanément indisponible. Réessayez dans un instant.');
        }
    }

    // Taman mn b3d promo : 100 b 10% = 90 (nafs l'7sab li f catalogue)
    public static function finalPrice(array $product): float
    {
        $price = (float) $product['prix'];
        $promo = (int) $product['promotion'];

        return $promo > 0 ? round($price * (100 - $promo) / 100, 2) : $price;
    }
}
