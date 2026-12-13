<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model dyal table images_produits : images dyal galerie.
// ordre_affichage : tartib li kaybanou bih
class ProductImage extends Model
{
    protected $table = 'images_produits';
    public $timestamps = false;

    protected $fillable = ['produit_id', 'chemin_image', 'ordre_affichage'];
}
