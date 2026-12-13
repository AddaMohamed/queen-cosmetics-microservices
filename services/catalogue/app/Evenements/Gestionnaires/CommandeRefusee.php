<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Support\Stock;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// commande.refusee {commande_id, reference} : le stock réservé revient (Stock::release est répétable).
class CommandeRefusee implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        if (! Str::isUuid($data['reference'] ?? null)) {
            Log::error('evenement_invalide', ['id' => $evenement['id'] ?? null, 'type' => 'commande.refusee']);

            return;
        }

        Stock::release($data['reference']);
    }
}
