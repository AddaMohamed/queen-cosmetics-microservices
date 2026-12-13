<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\PackItem;

// Catalogue msa7 produit b merra -> n7iydouh mn les packs (b7al l'projet l9dim).
// Ila b9a l'pack khawi, stock dyalo kaywelli 0.
class ProduitSupprime implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        PackItem::where('produit_id', (int) $data['produit_id'])->delete();
    }
}
