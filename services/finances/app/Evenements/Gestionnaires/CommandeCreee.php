<?php

namespace App\Evenements\Gestionnaires;

use App\Evenements\Gestionnaire;
use App\Models\Payment;

/**
 * commande.creee {commande_id, reference, client_id, client_nom, client_email, total, statut, date_commande} :
 * paiement « Non paye » à la livraison, comme OrderService::create du projet actuel. Même commande deux fois : rien ne change.
 */
class CommandeCreee implements Gestionnaire
{
    public function traiter(array $data, array $evenement): void
    {
        $statut = in_array($data['statut'] ?? null, [Payment::EN_ATTENTE, Payment::ACCEPTEE, Payment::REFUSEE, Payment::LIVREE], true)
            ? $data['statut'] : Payment::EN_ATTENTE;

        Payment::firstOrCreate(
            ['commande_id' => (int) $data['commande_id']],
            [
                'client_id' => (int) $data['client_id'],
                'client_nom' => mb_substr((string) $data['client_nom'], 0, 100),
                'client_email' => mb_substr((string) $data['client_email'], 0, 150),
                'statut_commande' => $statut,
                'date_commande' => $data['date_commande'],
                'montant' => round((float) $data['total'], 2),
                'methode' => 'Livraison',
                'statut' => $statut === Payment::LIVREE ? Payment::PAYE : Payment::NON_PAYE,
                'paye_le' => $statut === Payment::LIVREE ? now() : null,
            ],
        );
    }
}
