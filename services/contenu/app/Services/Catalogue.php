<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Client du catalogue (GET /internal/products?ids=, voir contracts/openapi/catalogue.yaml). */
class Catalogue
{
    /** Le produit s'il existe et n'est pas en corbeille, sinon null. 503 si le catalogue ne répond pas. */
    public function produit(int $id): ?array
    {
        try {
            $reponse = Http::timeout((int) config('services.interne.delai'))
                ->withHeaders(['X-Service-Token' => config('services.interne.token')])
                ->acceptJson()
                ->get(rtrim((string) config('services.catalogue.url'), '/').'/internal/products', ['ids' => (string) $id]);
        } catch (ConnectionException) {
            abort(503, 'Catalogue indisponible. Réessayez dans un instant.');
        }
        abort_unless($reponse->successful() && is_array($reponse->json()), 503, 'Catalogue indisponible. Réessayez dans un instant.');

        foreach ($reponse->json() as $produit) {
            if (($produit['id'] ?? null) === $id && empty($produit['supprime'])) {
                return $produit;
            }
        }

        return null;
    }
}
