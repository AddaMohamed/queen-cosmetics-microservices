<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\Payment;

/** commande.refusee {commande_id, reference} : statut « Refusee » (refus ou annulation). Rejouable sans effet double. */
class CommandeRefusee implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        Payment::changerStatut((int) $data['commande_id'], Payment::REFUSEE, 'commande.refusee');
    }
}
