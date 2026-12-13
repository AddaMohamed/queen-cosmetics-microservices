<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

// Client dyal service medias (C) : howa li kaykhzen les images.
// POST /internal/medias (fichier, nom) -> {fichier, url}
class Medias
{
    // Kayrj3 smiyat l'fichier (hiya li kankhzno f l'base). Ila ma kaynch fichier : null.
    public static function store(?UploadedFile $file, string $name): ?string
    {
        if (! $file) {
            return null;
        }

        // URL khawya + APP_ENV=local : l'exemple dyal tableau 4
        if (! config('services.medias.url') && app()->environment('local')) {
            return 'rouge-ab12.jpg';
        }

        try {
            $fichier = Http::baseUrl((string) config('services.medias.url'))->timeout(config('services.interne.delai'))->acceptJson()
                ->withHeaders(['X-Service-Token' => (string) config('services.interne.token')])
                ->attach('fichier', $file->getContent(), $file->getClientOriginalName())
                ->post('/internal/medias', ['nom' => $name])->throw()->json('fichier');

            return is_string($fichier) && $fichier !== '' ? $fichier : throw new RuntimeException('Réponse medias invalide.');
        } catch (Throwable $e) {
            report($e);
            abort(503, 'Service momentanément indisponible. Réessayez dans un instant.');
        }
    }
}
