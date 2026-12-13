<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Nafs JSON b7al l'ancien (frontend). « client » ghir f les pages de gestion.
class OrderResource extends JsonResource
{
    private const MESSAGES = [
        'En attente' => 'Votre commande a bien été reçue. Elle attend la validation de notre équipe.',
        'Acceptee'   => 'Bonne nouvelle ! Votre commande a été acceptée et est en préparation.',
        'Refusee'    => "Désolé, votre commande n'a pas pu être acceptée. Contactez-nous pour plus d'informations.",
        'Livree'     => 'Votre commande a été livrée. Merci de votre confiance !',
    ];

    private bool $avecClient = false;

    public function withClient(): static
    {
        $this->avecClient = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'date'           => $this->date_commande?->toIso8601String(),
            'total'          => (float) $this->total,
            'status'         => $this->statut,
            'status_message' => self::MESSAGES[$this->statut] ?? '',
            'is_new'         => $this->statut_vu !== $this->statut,
            'next_statuses'  => Order::TRANSITIONS[$this->statut] ?? [],
            'delivery'       => [
                'name'    => $this->nom_livraison,
                'phone'   => $this->telephone,
                'city'    => $this->ville,
                'address' => $this->adresse,
            ],
            // Le paiement officiel est tenu par finances ; ici on le déduit du statut
            'payment' => [
                'method' => 'Livraison',
                'status' => $this->statut === Order::LIVREE ? 'Paye' : 'Non paye',
                'amount' => (float) $this->total,
            ],
            'client' => $this->when($this->avecClient, fn () => ['id' => $this->client_id, 'name' => $this->client_nom, 'email' => $this->client_email]),
            'items' => OrderItemResource::collection($this->items),
        ];
    }
}
