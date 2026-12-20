<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Paiement à la livraison (table « paiements ») : « Non paye » → « Paye » quand la commande est livrée.
 * Copie de la commande reçue par les événements commande.* (le service commandes reste la référence).
 */
class Payment extends Model
{
    public const NON_PAYE = 'Non paye';
    public const PAYE = 'Paye';

    public const EN_ATTENTE = 'En attente';
    public const ACCEPTEE = 'Acceptee';
    public const REFUSEE = 'Refusee';
    public const LIVREE = 'Livree';

    /** Mêmes transitions que le projet actuel (Order::TRANSITIONS). */
    public const TRANSITIONS = [
        self::EN_ATTENTE => [self::ACCEPTEE, self::REFUSEE],
        self::ACCEPTEE => [self::LIVREE, self::REFUSEE],   // Refusee depuis Acceptee = « Annuler »
    ];

    protected $table = 'paiements';
    public $timestamps = false;

    protected $fillable = [
        'commande_id', 'client_id', 'client_nom', 'client_email', 'statut_commande',
        'date_commande', 'montant', 'methode', 'statut', 'paye_le',
    ];

    protected function casts(): array
    {
        return ['montant' => 'float', 'date_commande' => 'datetime', 'paye_le' => 'datetime'];
    }

    /**
     * Applique un changement de statut reçu par événement. Rejoué ou hors transition : rien ne change (journalisé).
     */
    public static function changerStatut(int $commandeId, string $nouveau, string $type): void
    {
        $p = static::where('commande_id', $commandeId)->lockForUpdate()->first();

        if (! $p) {
            // « creee » pas encore traitée : échouer pour que l'événement soit repris
            throw new \RuntimeException("finances : $type pour la commande $commandeId pas encore connue.");
        }
        if ($p->statut_commande === $nouveau) {
            return;
        }
        if ($nouveau === self::LIVREE && $p->statut_commande === self::EN_ATTENTE) {
            throw new \RuntimeException("finances : commande $commandeId livrée avant « acceptee », à reprendre.");
        }
        if (! in_array($nouveau, self::TRANSITIONS[$p->statut_commande] ?? [], true)) {
            Log::warning("finances : $type ignoré ({$p->statut_commande} → $nouveau impossible).", ['commande_id' => $commandeId]);

            return;
        }

        $p->statut_commande = $nouveau;
        if ($nouveau === self::LIVREE) {
            $p->statut = self::PAYE;
            $p->paye_le = now();
        }
        $p->save();
    }
}
