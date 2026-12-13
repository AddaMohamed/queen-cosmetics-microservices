<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Met à jour les copies du produit à partir d'un événement. Les valeurs sont des totaux (pas des +1) :
 * les rejouer ne change rien. Données invalides : ignorées, sinon l'événement serait relu sans fin.
 */
abstract class CopieProduit implements Gestionnaire
{
    /** @return array<string, array> colonne => règles de validation */
    abstract protected function regles(): array;

    public function traiter(array $data, array $evenement): void
    {
        $v = Validator::make($data, ['produit_id' => ['required', 'integer', 'min:1']] + $this->regles());
        if ($v->fails()) {
            Log::error('evenement_invalide', ['id' => $evenement['id'] ?? null, 'erreurs' => $v->errors()->all()]);

            return;
        }

        $copies = $v->validated();
        $id = $copies['produit_id'];
        unset($copies['produit_id']);

        // withTrashed : un produit restauré doit avoir les bons chiffres. Produit inconnu : rien à faire.
        Product::withTrashed()->whereKey($id)->update($copies);
    }
}
