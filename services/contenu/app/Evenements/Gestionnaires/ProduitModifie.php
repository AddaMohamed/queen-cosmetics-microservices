<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\Advertisement;

/** produit.modifie {produit_id, nom} : la publicité garde le nom à jour. Rejouable sans effet double. */
class ProduitModifie implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        Advertisement::where('produit_id', $data['produit_id'])->update(['produit_nom' => mb_substr((string) $data['nom'], 0, 100)]);
    }
}
