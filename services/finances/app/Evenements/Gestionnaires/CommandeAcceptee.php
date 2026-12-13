<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\Payment;

/** commande.acceptee {commande_id, reference} : statut « Acceptee ». Rejouable sans effet double. */
class CommandeAcceptee implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        Payment::changerStatut((int) $data['commande_id'], Payment::ACCEPTEE, 'commande.acceptee');
    }
}
