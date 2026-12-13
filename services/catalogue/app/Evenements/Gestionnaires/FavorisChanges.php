<?php

namespace App\Evenements\Gestionnaires;

// favori.compte_change {produit_id, nb_favoris}
class FavorisChanges extends CopieProduit
{
    protected function regles(): array
    {
        return ['nb_favoris' => ['required', 'integer', 'min:0']];
    }
}
