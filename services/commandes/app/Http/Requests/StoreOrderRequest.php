<?php

namespace App\Http\Requests;

use App\Support\Panier;
use Illuminate\Foundation\Http\FormRequest;

// Le rôle client est vérifié par la route (role:client). L'existence des produits est vérifiée chez catalogue.
class StoreOrderRequest extends FormRequest
{
    /** Nettoie le téléphone avant validation : « 06 12-34.56 78 » → « 0612345678 » */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'telephone' => preg_replace('/[\s.\-]/', '', (string) $this->input('telephone')),
            'nom'       => trim((string) $this->input('nom')),
            'ville'     => trim((string) $this->input('ville')),
            'adresse'   => trim((string) $this->input('adresse')),
        ]);
    }

    public function rules(): array
    {
        return [
            'items'              => ['required', 'array', 'min:1', 'max:'.Panier::MAX_LIGNES],
            'items.*.id'         => ['nullable', 'required_without:items.*.pack_id', 'integer', 'min:1'],
            'items.*.pack_id'    => ['nullable', 'integer', 'min:1'],
            'items.*.variant_id' => ['nullable', 'integer', 'min:1'],
            'items.*.quantity'   => ['required', 'integer', 'min:1', 'max:'.Panier::MAX_QTE],

            'nom'       => ['required', 'string', 'min:3', 'max:100'],
            'telephone' => ['required', 'regex:/^(\+212|00212|0)[5-7]\d{8}$/'],
            'ville'     => ['required', 'string', 'min:2', 'max:80'],
            'adresse'   => ['required', 'string', 'min:8', 'max:255'],
            'majeur'    => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required'       => 'Votre panier est vide.',
            'items.min'            => 'Votre panier est vide.',
            'items.max'            => 'Panier limité à '.Panier::MAX_LIGNES.' produits différents.',
            'items.*.variant_id.*' => 'Option de produit invalide.',
            'items.*.quantity.*'   => 'Quantité invalide (1 à '.Panier::MAX_QTE.' par produit).',
            'nom.*'                => 'Indiquez le nom de la personne qui réceptionne (3 à 100 caractères).',
            'telephone.*'          => 'Numéro de téléphone invalide (ex : 06 12 34 56 78).',
            'ville.*'              => 'Indiquez votre ville.',
            'adresse.*'            => 'Indiquez votre adresse complète (rue, n°, quartier — 8 caractères minimum).',
            'majeur.accepted'      => 'Vous devez confirmer avoir 18 ans ou plus pour passer commande.',
        ];
    }
}
