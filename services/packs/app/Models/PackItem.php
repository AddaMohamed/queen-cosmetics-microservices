<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Star f pack_produit : produit wa7d dakhel l'pack, w ch7al mn wa7da.
class PackItem extends Model
{
    protected $table = 'pack_produit';
    public $timestamps = false;
    public $incrementing = false;

    protected $fillable = ['pack_id', 'produit_id', 'quantite'];

    protected function casts(): array
    {
        return ['pack_id' => 'integer', 'produit_id' => 'integer', 'quantite' => 'integer'];
    }
}
