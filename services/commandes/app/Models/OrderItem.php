<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $table = 'details_commandes';
    public $timestamps = false;

    protected $fillable = ['commande_id', 'produit_id', 'variante_id', 'pack_id', 'nom_produit', 'nom_variante', 'nom_pack', 'image_produit', 'quantite', 'prix_unitaire'];

    protected function casts(): array
    {
        return ['produit_id' => 'integer', 'quantite' => 'integer', 'prix_unitaire' => 'float'];
    }
}
