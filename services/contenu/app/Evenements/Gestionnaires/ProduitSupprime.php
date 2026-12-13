<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\Advertisement;

/**
 * produit.supprime {produit_id} (suppression définitive) : la publicité reste, sans produit lié
 * (comme ON DELETE SET NULL dans le projet actuel).
 */
class ProduitSupprime implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        Advertisement::where('produit_id', $data['produit_id'])->update(['produit_id' => null, 'produit_nom' => null]);
    }
}
