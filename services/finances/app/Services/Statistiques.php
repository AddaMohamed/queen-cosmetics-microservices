<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Lit GET /internal/stats de catalogue, commandes et identite (en parallèle, 3 s maximum chacun).
 * Si un des trois échoue : 503 (rien n'est inventé ni gardé en cache).
 */
class Statistiques
{
    public const MESSAGE_503 = 'Statistiques indisponibles. Réessayez dans un instant.';

    /** @return array{catalogue: array, commandes: array, identite: array} */
    public function lire(): array
    {
        $delai = (int) config('services.interne.delai');
        $jeton = (string) config('services.interne.token');

        try {
            $reponses = Http::pool(fn (Pool $pool) => [
                $pool->as('catalogue')->withHeaders(['X-Service-Token' => $jeton])->timeout($delai)->get(config('services.catalogue.url').'/internal/stats'),
                $pool->as('commandes')->withHeaders(['X-Service-Token' => $jeton])->timeout($delai)->get(config('services.commandes.url').'/internal/stats'),
                $pool->as('identite')->withHeaders(['X-Service-Token' => $jeton])->timeout($delai)->get(config('services.identite.url').'/internal/stats'),
            ]);
        } catch (ConnectionException) {
            abort(503, self::MESSAGE_503);
        }

        $out = [];
        foreach (['catalogue', 'commandes', 'identite'] as $service) {
            $r = $reponses[$service] ?? null;
            abort_unless($r instanceof Response && $r->successful() && is_array($r->json()), 503, self::MESSAGE_503);
            $out[$service] = $r->json();
        }

        return $out;
    }
}
