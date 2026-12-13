<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// Model : kaymettel table "produits" f l'base. Koul objet = star wa7d.
class Product extends Model
{
    // SoftDeletes : delete() ma kaymsa7ch b s7, ghir kay3mmer supprime_le (corbeille).
    // W les requêtes 3adiyin ma kaybanouch fihom dakchi li f corbeille.
    use SoftDeletes;   // « supprimer » = corbeille

    const DELETED_AT = 'supprime_le';

    // Smiyat table (hit smiya b français, Laravel ma ghadich y3rfha bo7do)
    // $timestamps = false : table ma fihach created_at / updated_at
    protected $table = 'produits';
    public $timestamps = false;

    // Les colonnes li nqdrou n3mrohom b Product::create([...])
    protected $fillable = [
        'nom', 'categorie', 'sous_categorie', 'marque', 'details', 'tranche_age', 'prix', 'quantite_stock', 'image', 'promotion',
        'note_moyenne', 'nb_avis', 'nb_favoris',
    ];

    // Bach PHP yakhod l'qima b type s7i7 (raqm, machi texte)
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

    // Produit 3ndo bzaf dyal variantes (couleur, taille, volume...)
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'produit_id')->orderBy('id');
    }

    // Produit 3ndo bzaf dyal images (galerie)
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'produit_id');
    }

    // Ila produit 3ndo variantes, stock dyalo = majmou3 stock dyalhom
    public function syncVariantStock(): void
    {
        if ($this->variants()->exists()) {
            $this->update(['quantite_stock' => (int) $this->variants()->sum('quantite_stock')]);
        }
    }

    /** Catalogue actif seulement (sans la corbeille) */
    // faible = bqaw bin 1 w 5 ; unites = ch7al dyal pièces f stock
    public static function stats(): array
    {
        return [
            'total'   => static::count(),
            'rupture' => static::where('quantite_stock', '<=', 0)->count(),
            'faible'  => static::whereBetween('quantite_stock', [1, 5])->count(),
            'unites'  => (int) static::sum('quantite_stock'),
        ];
    }

    /** En stock d'abord, puis les plus récents */
    // Product::forShop() : (quantite_stock <= 0) kat3ti false l dakchi li kayn, w false kayji l'awwal
    public function scopeForShop(Builder $q): Builder
    {
        return $q->orderByRaw('quantite_stock <= 0')->orderByDesc('id');
    }

    /**
     * % de réduction appliqué. La réduction des publicités (service contenu) n'est pas encore
     * transmise au catalogue : aucun contrat ne la prévoit.
     */
    // Ch7al dyal % de réduction kaynqs mn taman
    public function promoPercent(): int
    {
        return (int) $this->promotion;
    }

    /** Prix réellement payé par le client */
    // Taman li ghadi ykhlles client. Mital : 200 b 25% = 200 * 75 / 100 = 150
    public function finalPrice(?ProductVariant $variant = null): float
    {
        $base = $this->basePrice($variant);
        $pc = $this->promoPercent();

        return $pc > 0 ? round($base * (100 - $pc) / 100, 2) : $base;
    }

    /** Prix avant promo : celui de la variante s'il est renseigné, sinon celui du produit */
    // Ila variante 3ndha taman khass biha nakhdouh, sinon taman dyal produit (?? = ila kan null)
    public function basePrice(?ProductVariant $variant = null): float
    {
        return (float) ($variant?->prix ?? $this->prix);
    }

    // N7wlou smiyat fichier l lien kaml : APP_URL (Gateway) + /images/ + smiya
    public static function urlImage(?string $file): ?string
    {
        return $file ? rtrim((string) config('app.url'), '/').'/images/'.$file : null;
    }
}
