<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Client du service medias (POST/DELETE /internal/medias, voir contracts/openapi/medias.yaml). */
class Medias
{
    /** Envoie l'image et renvoie le nom du fichier à garder. $champ = champ du formulaire (pour l'erreur 422). */
    public function envoyer(UploadedFile $fichier, string $nom, string $champ = 'image'): string
    {
        try {
            $reponse = $this->appel()
                ->attach('fichier', file_get_contents($fichier->getRealPath()), 'image')
                ->post($this->url('/internal/medias'), ['nom' => $nom]);
        } catch (ConnectionException) {
            abort(503, 'Service des images indisponible.');
        }

        if ($reponse->status() === 422) {
            throw ValidationException::withMessages([$champ => $reponse->json('errors.fichier.0') ?? 'Image invalide.']);
        }
        abort_unless($reponse->status() === 201 && is_string($reponse->json('fichier')), 503, 'Service des images indisponible.');

        return $reponse->json('fichier');
    }

    /** Supprime l'image. Sans effet sur l'action de l'admin : un échec est seulement journalisé. */
    public function supprimer(?string $fichier): void
    {
        if (! $fichier) {
            return;
        }
        try {
            $reponse = $this->appel()->delete($this->url('/internal/medias/'.rawurlencode($fichier)));
            if ($reponse->status() !== 204) {
                Log::warning('medias_suppression_echec', ['fichier' => $fichier, 'status' => $reponse->status()]);
            }
        } catch (ConnectionException $e) {
            Log::warning('medias_suppression_echec', ['fichier' => $fichier, 'erreur' => $e->getMessage()]);
        }
    }

    private function appel()
    {
        return Http::timeout((int) config('services.interne.delai'))
            ->withHeaders(['X-Service-Token' => config('services.interne.token')])
            ->acceptJson();
    }

    private function url(string $chemin): string
    {
        return rtrim((string) config('services.medias.url'), '/').$chemin;
    }
}
