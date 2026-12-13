<?php

namespace App\Http\Requests;

use App\Services\Catalogue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Le rôle admin est exigé par la route (middleware `role:admin`). */
class AdvertisementRequest extends FormRequest
{
    /** Produit lu dans le catalogue pendant la validation (nom copié dans la publicité). */
    public ?array $produit = null;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'titre'      => trim((string) $this->input('titre')),
            'reduction'  => $this->filled('reduction') ? $this->input('reduction') : 0,
            'produit_id' => $this->filled('produit_id') && (int) $this->input('produit_id') > 0 ? $this->input('produit_id') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'titre'      => ['required', 'string', 'max:100'],
            'reduction'  => ['integer', 'min:0', 'max:90'],
            'produit_id' => ['nullable', 'integer'],
            'image'      => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:3072', 'dimensions:max_width=6000,max_height=6000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->has('produit_id') || ! $this->input('produit_id')) {
                return;
            }
            // Pas de base commune : le produit est vérifié auprès du catalogue.
            $this->produit = app(Catalogue::class)->produit((int) $this->input('produit_id'));
            if (! $this->produit) {
                $v->errors()->add('produit_id', 'Produit introuvable.');
            } elseif ((int) $this->input('reduction') === 0) {
                $v->errors()->add('reduction', 'Pour lier un produit, indiquez une réduction supérieure à 0.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'titre.*'           => 'Le titre est obligatoire (100 caractères max).',
            'reduction.*'       => 'La réduction doit être un entier entre 0 et 90 (0 = pas de badge).',
            'produit_id.*'      => 'Produit introuvable.',
            'image.mimetypes'   => "Format d'image non accepté (JPG, PNG, WEBP ou GIF).",
            'image.max'         => "L'image ne doit pas dépasser 3 Mo.",
            'image.*'           => 'Image invalide ou trop grande (6000 px maximum).',
        ];
    }
}
