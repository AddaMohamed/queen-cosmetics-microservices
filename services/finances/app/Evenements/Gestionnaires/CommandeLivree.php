<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\Payment;

/** commande.livree {commande_id, reference} : statut « Livree » et paiement « Paye ». Rejouable sans effet double. */
class CommandeLivree implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        Payment::changerStatut((int) $data['commande_id'], Payment::LIVREE, 'commande.livree');
    }
}
