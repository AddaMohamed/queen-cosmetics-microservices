<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const EN_ATTENTE = 'En attente';
    public const ACCEPTEE   = 'Acceptee';
    public const REFUSEE    = 'Refusee';
    public const LIVREE     = 'Livree';

    public const STATUTS = [self::EN_ATTENTE, self::ACCEPTEE, self::LIVREE, self::REFUSEE];

    /** Transitions autorisées pour le responsable des commandes */
    public const TRANSITIONS = [
        self::EN_ATTENTE => [self::ACCEPTEE, self::REFUSEE],
        self::ACCEPTEE   => [self::LIVREE, self::REFUSEE],   // Refusee depuis Acceptee = « Annuler »
    ];

    /** Limites anti-abus (identiques à l'ancien site) */
    public const MAX_EN_ATTENTE_PAR_CLIENT = 5;
    public const MAX_PAR_HEURE = 10;

    protected $table = 'commandes';
    public $timestamps = false;

    protected $fillable = ['reference', 'client_id', 'client_nom', 'client_email', 'total', 'statut', 'nom_livraison', 'telephone', 'ville', 'adresse', 'statut_vu'];

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'total' => 'float', 'date_commande' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'commande_id')->orderBy('id');
    }

    public function logStatus(int $par): void
    {
        DB::table('historique_statuts')->insert(['commande_id' => $this->id, 'statut' => $this->statut, 'par_id' => $par]);
    }
}
