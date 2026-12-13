<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

// Appels l identite, catalogue w packs : 3 s max, sinon 503.
class Services
{
    private const INDISPONIBLE = 'Service momentanément indisponible. Réessayez dans un instant.';

    /** @return array{nom:string, email:string} */
    public static function user(int $id): array
    {
        return self::lire(fn () => self::http('identite')->get("/internal/users/{$id}")->throw()->json());
    }

    /** @return array<int, array> produits par id */
    public static function products(array $ids): array
    {
        return self::parIds('catalogue', '/internal/products', $ids);
    }

    /** @return array<int, array> packs par id */
    public static function packs(array $ids): array
    {
        return self::parIds('packs', '/internal/packs', $ids);
    }

    /** 422 ila stock ma kafich ; 503 ila catalogue ma jawbch (w kan7awlo n7rrro) */
    public static function reserve(string $reference, array $lignes): void
    {
        try {
            $reponse = self::http('catalogue')->post('/internal/stock/reservations', ['reference' => $reference, 'lignes' => $lignes]);
            if ($reponse->status() !== 409) {
                $reponse->throw();

                return;
            }
        } catch (Throwable $e) {
            report($e);
            self::releaseQuietly($reference);   // momkin réservation dazt w jawab tl3b
            abort(503, self::INDISPONIBLE);
        }

        throw ValidationException::withMessages(['items' => $reponse->json('message')]);
    }

    public static function confirm(string $reference): void
    {
        self::lire(fn () => self::http('catalogue')->post("/internal/stock/reservations/{$reference}/confirm")->throw());
    }

    public static function release(string $reference): void
    {
        self::lire(fn () => self::http('catalogue')->delete("/internal/stock/reservations/{$reference}")->throw());
    }

    // Mn b3d échec : ila hta libérer ma khdmatch, réservation katsali bo7dha f 10 min
    public static function releaseQuietly(string $reference): void
    {
        try {
            self::release($reference);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private static function parIds(string $service, string $chemin, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (! $ids) {
            return [];
        }

        return self::lire(fn () => array_column(self::http($service)->get($chemin, ['ids' => implode(',', $ids)])->throw()->json(), null, 'id'));
    }

    private static function http(string $service): PendingRequest
    {
        return Http::baseUrl((string) config("services.{$service}.url"))->timeout(config('services.interne.delai'))->acceptJson()
            ->withHeaders(['X-Service-Token' => (string) config('services.interne.token')]);
    }

    private static function lire(callable $appel): mixed
    {
        try {
            return $appel();
        } catch (Throwable $e) {
            report($e);
            abort(503, self::INDISPONIBLE);
        }
    }
}
