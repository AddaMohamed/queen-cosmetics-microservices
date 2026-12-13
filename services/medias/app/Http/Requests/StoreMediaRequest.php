<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /internal/medias (multipart) : fichier + nom.
 * Mêmes règles que les FormRequest du projet actuel (formats, 3 Mo, 6000 px), mais tirées du CONTENU
 * du fichier : un SVG, un script PHP ou un HTML renommé en .jpg est refusé.
 */
class StoreMediaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'fichier' => [
                'bail', 'required', 'file',
                'mimetypes:'.implode(',', array_keys(config('medias.types'))),
                'max:'.config('medias.taille_max_ko'),
                'dimensions:max_width='.config('medias.dimension_max').',max_height='.config('medias.dimension_max'),
            ],
            'nom' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'fichier.required' => "Aucune image n'a été envoyée.",
            'fichier.mimetypes' => "Format d'image non accepté (JPG, PNG, WEBP ou GIF).",
            'fichier.max' => "L'image ne doit pas dépasser 3 Mo.",
            'fichier.*' => 'Image invalide.',
            'nom.required' => "Le nom de l'image est obligatoire.",
        ];
    }
}
