<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Model dyal table packs. Hna ghir les infos dyal l'pack ;
// smiya, taman w stock dyal les produits kayjiw mn catalogue (App\Support\Catalogue).
class Pack extends Model
{
    protected $table = 'packs';
    public $timestamps = false;

    protected $fillable = ['nom', 'description', 'image', 'prix_promo', 'est_actif', 'couleur_fond', 'couleur_texte', 'texte_bouton'];

    protected function casts(): array
    {
        return ['prix_promo' => 'float', 'est_actif' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PackItem::class, 'pack_id')->orderBy('produit_id');
    }

    /** Remplace le contenu du pack. @param array<int, int> $quantities produit_id => quantité */
    public function syncItems(array $quantities): void
    {
        $this->items()->delete();
        foreach ($quantities as $productId => $quantity) {
            $this->items()->create(['produit_id' => $productId, 'quantite' => $quantity]);
        }
    }
}
