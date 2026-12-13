<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdvertisementRequest;
use App\Http\Resources\AdvertisementResource;
use App\Models\Advertisement;
use App\Services\Medias;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdvertisementController extends Controller
{
    public function __construct(private Medias $medias) {}

    public function index(): AnonymousResourceCollection
    {
        return AdvertisementResource::collection(Advertisement::orderByDesc('id')->get());
    }

    public function store(AdvertisementRequest $request): JsonResponse
    {
        $image = $request->file('image') ? $this->medias->envoyer($request->file('image'), $request->input('titre')) : null;

        try {
            $ad = Advertisement::create($this->donnees($request) + ['image' => $image]);
        } catch (\Throwable $e) {
            $this->medias->supprimer($image);   // pas d'image orpheline
            throw $e;
        }

        return response()->json([
            'message'       => "Publicité « {$ad->titre} » ajoutée : elle défile déjà sur l'accueil.",
            'advertisement' => new AdvertisementResource($ad),
        ], 201);
    }

    public function update(AdvertisementRequest $request, string $id): JsonResponse
    {
        $advertisement = Advertisement::findOrFail($id);
        $data = $this->donnees($request);
        $ancienne = $advertisement->image;
        $nouvelle = $request->file('image') ? $this->medias->envoyer($request->file('image'), $request->input('titre')) : null;
        if ($nouvelle) {
            $data['image'] = $nouvelle;
        }

        try {
            $advertisement->update($data);
        } catch (\Throwable $e) {
            $this->medias->supprimer($nouvelle);
            throw $e;
        }
        if ($nouvelle) {
            $this->medias->supprimer($ancienne);
        }

        return response()->json([
            'message'       => "Publicité « {$advertisement->titre} » mise à jour.",
            'advertisement' => new AdvertisementResource($advertisement->fresh()),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $advertisement = Advertisement::findOrFail($id);
        $titre = $advertisement->titre;
        $image = $advertisement->image;
        $advertisement->delete();
        $this->medias->supprimer($image);

        return response()->json(['message' => "Publicité « {$titre} » supprimée."]);
    }

    private function donnees(AdvertisementRequest $request): array
    {
        return [
            'titre'       => $request->input('titre'),
            'reduction'   => (int) $request->input('reduction'),
            'produit_id'  => $request->produit ? (int) $request->produit['id'] : null,
            'produit_nom' => $request->produit['nom'] ?? null,
        ];
    }
}
