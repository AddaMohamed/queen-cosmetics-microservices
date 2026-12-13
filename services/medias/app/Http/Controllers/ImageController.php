<?php

namespace App\Http\Controllers;

use App\Services\Images;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** GET /images/{fichier} : affichage public (la Gateway route /images/* ici). */
class ImageController extends Controller
{
    public function show(Images $images, string $fichier): BinaryFileResponse
    {
        $chemin = $images->trouver($fichier);
        abort_if($chemin === null, 404);

        $ext = pathinfo($fichier, PATHINFO_EXTENSION);
        $type = array_search($ext, config('medias.types'), true) ?: 'application/octet-stream';

        return response()->file($chemin, [
            'Content-Type' => $type,
            // Noms aléatoires, jamais réécrits : le navigateur peut garder le fichier.
            'Cache-Control' => 'public, max-age=31536000, immutable',
            // Même si un fichier piégé arrivait ici, le navigateur ne l'exécute pas.
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Content-Disposition' => 'inline',
        ]);
    }
}
