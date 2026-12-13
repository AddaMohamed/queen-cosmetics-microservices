<?php

namespace App\Http\Controllers;

use App\Services\Images;
use Illuminate\Http\JsonResponse;

class SanteController extends Controller
{
    public function __invoke(Images $images): JsonResponse
    {
        // Ce service n'a ni base ni Redis : seule la possibilité d'écrire dans le dossier des images compte.
        $dossier = $images->dossier();
        $ok = (is_dir($dossier) || @mkdir($dossier, 0775, true)) && is_writable($dossier);

        return response()->json(
            ['status' => $ok ? 'ok' : 'degrade', 'service' => 'medias', 'disque' => $ok ? 'ok' : 'indisponible'],
            $ok ? 200 : 503
        );
    }
}
