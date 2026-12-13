<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Appels vers catalogue et identite (délai 3 s, sinon 503).
 * Tant que l'URL est vide ET que APP_ENV=local, la réponse est simulée.
 */
class Services
{
    /** Produit visible en boutique, ou null (inconnu ou en corbeille). */
    public static function product(int $id): ?array
    {
        if (self::simulated('catalogue')) {
            return ['id' => $id, 'nom' => "Produit {$id} (simulé)"];
        }
        $found = self::get('catalogue', '/internal/products', ['ids' => $id])[0] ?? null;

        return $found && ! ($found['supprime'] ?? false) ? $found : null;
    }

    /** @return array{nom:string, email:string, image:?string} */
    public static function user(int $id): array
    {
        if (self::simulated('identite')) {
            return ['nom' => "Client {$id} (simulé)", 'email' => "client{$id}@simule.invalid", 'image' => null];
        }

        return self::get('identite', "/internal/users/{$id}");
    }

    private static function simulated(string $service): bool
    {
        return ! config("services.{$service}.url") && app()->environment('local');
    }

    private static function get(string $service, string $path, array $query = []): array
    {
        try {
            return Http::baseUrl((string) config("services.{$service}.url"))->timeout(3)->acceptJson()
                ->withHeaders(['X-Service-Token' => (string) config('services.internal_token')])
                ->get($path, $query)->throw()->json();
        } catch (Throwable $e) {
            report($e);
            abort(503, 'Service momentanément indisponible. Réessayez dans un instant.');
        }
    }
}
