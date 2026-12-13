<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

// Client dyal service commandes. Kanst3mlouh ghir bach n3rfou wach produit tcommanda.
// PROPOSITION (à approuver) : GET /internal/products/commandes?ids=1,2 -> {"1": 4} ; absent = 0
class Commandes
{
    // Ch7al dyal les commandes fihom had l'produit
    public static function countForProduct(int $productId): int
    {
        // URL khawya + APP_ENV=local : l'exemple dyal tableau 4
        if (! config('services.commandes.url') && app()->environment('local')) {
            return [1 => 4][$productId] ?? 0;
        }

        try {
            $counts = Http::baseUrl((string) config('services.commandes.url'))->timeout(config('services.interne.delai'))->acceptJson()
                ->withHeaders(['X-Service-Token' => (string) config('services.interne.token')])
                ->get('/internal/products/commandes', ['ids' => $productId])->throw()->json();

            // Ila jawab machi tableau, mansta3mlouhch : 7sn 503 mn nmsa7ou produit b ghalat
            return is_array($counts) ? (int) ($counts[$productId] ?? 0) : throw new RuntimeException('Réponse commandes invalide.');
        } catch (Throwable $e) {
            report($e);
            abort(503, 'Service momentanément indisponible. Réessayez dans un instant.');
        }
    }
}
