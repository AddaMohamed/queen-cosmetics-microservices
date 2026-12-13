<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model dyal table variantes_produits : koul variante 3ndha stock dyalha, w momkin taman dyalha
class ProductVariant extends Model
{
    protected $table = 'variantes_produits';
    public $timestamps = false;

    protected $fillable = ['produit_id', 'couleur', 'taille', 'volume_ml', 'poids_g', 'quantite_pieces', 'quantite_stock', 'prix'];

    protected function casts(): array
    {
        return ['volume_ml' => 'integer', 'poids_g' => 'integer', 'quantite_pieces' => 'integer', 'quantite_stock' => 'integer', 'prix' => 'float'];
    }

    // Kayjm3 la taille f texte wa7d, mital "50 ml" wla "M". array_filter kay7iyed l'khawyin.
    public function sizeLabel(): ?string
    {
        $parts = array_filter([
            $this->taille,
            $this->volume_ml ? "{$this->volume_ml} ml" : null,
            $this->poids_g ? "{$this->poids_g} g" : null,
            $this->quantite_pieces ? "{$this->quantite_pieces} pcs" : null,
        ]);

        return $parts ? implode(' · ', $parts) : null;
    }
}
