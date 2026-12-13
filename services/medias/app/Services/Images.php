<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stockage des images. Repris de ImageUploader du projet actuel : nom aléatoire, extension tirée du
 * type réel du fichier. Le fichier est supposé déjà validé (StoreMediaRequest).
 */
class Images
{
    /** Nom d'un fichier de ce service : <slug>-<8 hex>.<ext>. Tout autre nom est refusé (traversée de dossier). */
    public const MOTIF = '[a-z0-9]+(?:-[a-z0-9]+)*\\.(?:jpg|png|webp|gif)';

    public function enregistrer(UploadedFile $fichier, string $nom): string
    {
        $dossier = $this->dossier();
        if (! is_dir($dossier) && ! @mkdir($dossier, 0775, true) && ! is_dir($dossier)) {
            abort(503, 'Stockage des images indisponible.');
        }

        $ext = config('medias.types')[$fichier->getMimeType()] ?? abort(422, 'Image invalide.');
        $slug = Str::limit(Str::slug($nom) ?: 'image', 40, '');
        $slug = rtrim($slug, '-') ?: 'image';
        $nomFinal = $slug.'-'.bin2hex(random_bytes(4)).'.'.$ext;

        $fichier->move($dossier, $nomFinal);
        @chmod($dossier.DIRECTORY_SEPARATOR.$nomFinal, 0644);

        return $nomFinal;
    }

    public function supprimer(string $fichier): void
    {
        $chemin = $this->chemin($fichier);
        if (is_file($chemin)) {
            @unlink($chemin);
        }
    }

    /** Chemin d'un fichier existant, ou null (nom invalide, absent). */
    public function trouver(string $fichier): ?string
    {
        if (! self::nomValide($fichier)) {
            return null;
        }
        $chemin = $this->chemin($fichier);

        return is_file($chemin) ? $chemin : null;
    }

    public static function nomValide(string $fichier): bool
    {
        return (bool) preg_match('/^'.self::MOTIF.'$/', $fichier);
    }

    public function url(string $fichier): string
    {
        return rtrim((string) config('app.url'), '/').'/images/'.$fichier;
    }

    public function dossier(): string
    {
        return rtrim((string) config('medias.dossier'), '/\\');
    }

    private function chemin(string $fichier): string
    {
        // Le nom est validé par le motif ; basename() en plus, par prudence.
        return $this->dossier().DIRECTORY_SEPARATOR.basename($fichier);
    }
}
