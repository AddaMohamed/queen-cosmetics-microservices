<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\Payment;

/** utilisateur.anonymise {utilisateur_id, nom, email} : le client n'apparaît plus dans les finances. Rejouable. */
class UtilisateurAnonymise implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        Payment::where('client_id', (int) $data['utilisateur_id'])->update([
            'client_nom' => mb_substr((string) $data['nom'], 0, 100),
            'client_email' => mb_substr((string) $data['email'], 0, 150),
        ]);
    }
}
