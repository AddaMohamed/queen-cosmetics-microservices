<?php

namespace App\Http\Controllers;

use App\Models\HomeSetting;
use App\Services\Catalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Sections de l'accueil : lecture publique, modification par l'admin. */
class HomeController extends Controller
{
    /** GET /api/home */
    public function show(): JsonResponse
    {
        return response()->json(HomeSetting::current());
    }

    /** PUT /api/admin/home : les clés envoyées sont remplacées, les autres gardent leur valeur */
    public function update(Request $request, Catalogue $catalogue): JsonResponse
    {
        $flag = ['sometimes', 'required', 'boolean'];
        $title = ['sometimes', 'required', 'string', 'max:80'];
        $color = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $data = $request->validate([
            'services_visible'     => $flag,
            'services'             => ['sometimes', 'required', 'array', 'size:4'],
            'services.*.title'     => ['required', 'string', 'max:60'],
            'services.*.text'      => ['required', 'string', 'max:100'],
            'spotlight_visible'    => $flag,
            'spotlight_label'      => $title,
            'spotlight_product_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'spotlight_color'      => ['sometimes', ...$color],
            'reviews_visible'      => $flag,
            'reviews_title'        => $title,
            'brands_visible'       => $flag,
            'brands'               => ['sometimes', 'nullable', 'array', 'max:100'],
            'brands.*.name'        => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'brands.*.active'      => ['required', 'boolean'],
        ], [
            '*.regex'       => 'Couleur invalide : utilisez le format #RRGGBB.',
            'brands.*'      => 'Chaque marque doit avoir un nom unique (60 caractères max).',
            'services.*'    => 'Chaque service doit avoir un titre (60 caractères max) et un texte (100 max).',
            '*.*'           => 'Valeur invalide.',
        ]);

        foreach (['services_visible', 'spotlight_visible', 'reviews_visible', 'brands_visible'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = (bool) $data[$key];
            }
        }
        if (isset($data['brands'])) {
            $data['brands'] = array_values(array_map(fn ($b) => ['name' => $b['name'], 'active' => (bool) $b['active']], $data['brands']));
        }
        if (isset($data['spotlight_product_id'])) {
            $data['spotlight_product_id'] = (int) $data['spotlight_product_id'];
            if (! $catalogue->produit($data['spotlight_product_id'])) {
                throw ValidationException::withMessages(['spotlight_product_id' => 'Produit introuvable.']);
            }
        }

        HomeSetting::store($data);

        return $this->saved('Accueil enregistré.');
    }

    /** DELETE /api/admin/home : retour à l'accueil d'origine */
    public function reset(): JsonResponse
    {
        HomeSetting::query()->delete();

        return $this->saved("Accueil d'origine rétabli.");
    }

    private function saved(string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'home' => HomeSetting::current()]);
    }
}
