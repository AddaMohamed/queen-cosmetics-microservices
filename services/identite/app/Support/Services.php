<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Appels vers les autres services (délai 3 s, sinon 503).
 * Tant que leur URL est vide ET que APP_ENV=local, la réponse est simulée.
 */
class Services
{
    /** @return array<int, array{total:int, en_cours:int}> */
    public static function orders(array $userIds): array
    {
        if (! $userIds || self::simulated('commandes')) {
            return [];
        }

        return self::call(fn () => self::http('commandes')->get('/internal/users/commandes', ['ids' => implode(',', $userIds)])->throw()->json());
    }

    public static function storeImage(UploadedFile $file, string $name): string
    {
        if (self::simulated('medias')) {
            return Str::slug($name).'-simule.'.($file->guessExtension() ?: 'jpg');
        }

        return self::call(fn () => self::http('medias')->attach('fichier', $file->getContent(), $file->getClientOriginalName())
            ->post('/internal/medias', ['nom' => $name])->throw()->json('fichier'));
    }

    public static function deleteImage(?string $file): void
    {
        if (! $file || self::simulated('medias')) {
            return;
        }
        try {
            self::http('medias')->delete('/internal/medias/'.rawurlencode($file))->throw();
        } catch (Throwable $e) {
            report($e);   // un fichier orphelin ne doit pas bloquer la demande
        }
    }

    private static function simulated(string $service): bool
    {
        return ! config("services.{$service}.url") && app()->environment('local');
    }

    private static function http(string $service): PendingRequest
    {
        return Http::baseUrl((string) config("services.{$service}.url"))->timeout(3)->acceptJson()
            ->withHeaders(['X-Service-Token' => (string) config('services.internal_token')]);
    }

    private static function call(callable $request): mixed
    {
        try {
            return $request();
        } catch (Throwable $e) {
            report($e);
            abort(503, 'Service momentanément indisponible. Réessayez dans un instant.');
        }
    }
}
