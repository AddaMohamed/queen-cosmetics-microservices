<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Services\Images;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** Routes /internal/medias : appelées par les autres services (X-Service-Token). */
class MediaInterneController extends Controller
{
    public function __construct(private Images $images) {}

    /** POST /internal/medias -> 201 {fichier, url} */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $fichier = $this->images->enregistrer($request->file('fichier'), $request->validated('nom'));

        return response()->json(['fichier' => $fichier, 'url' => $this->images->url($fichier)], 201);
    }

    /** DELETE /internal/medias/{fichier} -> 204 (aussi si le fichier n'existe plus : appel répétable). */
    public function destroy(string $fichier): Response
    {
        $this->images->supprimer($fichier);

        return response()->noContent();
    }
}
