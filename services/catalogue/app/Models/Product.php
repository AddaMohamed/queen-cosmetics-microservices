<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;   // « supprimer » = corbeille

    const DELETED_AT = 'supprime_le';

    protected $table = 'produits';
    public $timestamps = false;

    protected $fillable = [
        'nom', 'categorie', 'sous_categorie', 'marque', 'details', 'tranche_age', 'prix', 'quantite_stock', 'image', 'promotion',
        'note_moyenne', 'nb_avis', 'nb_favoris',
    ];

    protected function casts(): array
    {
        return [
            'prix'           => 'float',
            'quantite_stock' => 'integer',
            'promotion'      => 'integer',
            'note_moyenne'   => 'float',
            'nb_avis'        => 'integer',
            'nb_favoris'     => 'integer',
        ];
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'produit_id')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'produit_id');
    }

    /** En stock d'abord, puis les plus récents */
    public function scopeForShop(Builder $q): Builder
    {
        return $q->orderByRaw('quantite_stock <= 0')->orderByDesc('id');
    }

    /**
     * % de réduction appliqué. La réduction des publicités (service contenu) n'est pas encore
     * transmise au catalogue : aucun contrat ne la prévoit.
     */
    public function promoPercent(): int
    {
        return (int) $this->promotion;
    }

    /** Prix réellement payé par le client */
    public function finalPrice(?ProductVariant $variant = null): float
    {
        $base = $this->basePrice($variant);
        $pc = $this->promoPercent();

        return $pc > 0 ? round($base * (100 - $pc) / 100, 2) : $base;
    }

    /** Prix avant promo : celui de la variante s'il est renseigné, sinon celui du produit */
    public function basePrice(?ProductVariant $variant = null): float
    {
        return (float) ($variant?->prix ?? $this->prix);
    }

    public static function urlImage(?string $file): ?string
    {
        return $file ? rtrim((string) config('app.url'), '/').'/images/'.$file : null;
    }
}
