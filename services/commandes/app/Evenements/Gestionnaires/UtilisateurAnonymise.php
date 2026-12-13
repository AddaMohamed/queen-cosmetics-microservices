<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

// utilisateur.anonymise {utilisateur_id, nom, email} : les commandes restent, sans le nom ni l'e-mail du compte.
class UtilisateurAnonymise implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        $v = Validator::make($data, [
            'utilisateur_id' => ['required', 'integer', 'min:1'],
            'nom'            => ['required', 'string', 'max:100'],
            'email'          => ['required', 'string', 'max:150'],
        ]);
        if ($v->fails()) {
            // Ignoré : relire un événement invalide ne le corrigerait pas
            Log::error('evenement_invalide', ['id' => $evenement['id'] ?? null, 'erreurs' => $v->errors()->all()]);

            return;
        }

        Order::where('client_id', $data['utilisateur_id'])->update(['client_nom' => $data['nom'], 'client_email' => $data['email']]);
    }
}
