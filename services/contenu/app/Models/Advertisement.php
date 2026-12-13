<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Advertisement extends Model
{
    protected $table = 'publicites';
    public $timestamps = false;

    // produit_id / produit_nom : copie de catalogue (pas de clé étrangère), tenue à jour par les événements produit.*
    protected $fillable = ['titre', 'image', 'reduction', 'produit_id', 'produit_nom'];

    protected function casts(): array
    {
        return ['reduction' => 'integer', 'produit_id' => 'integer'];
    }
}
