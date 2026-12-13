<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Même forme JSON qu'aujourd'hui. « buyers » manque : il vient des commandes et aucun contrat ne le fournit.
 *
 * @mixin \App\Models\Product
 */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $stock = (int) $this->quantite_stock;

        return [
            'id'             => $this->id,
            'name'           => $this->nom,
            'category'       => $this->categorie,
            'price'          => $this->finalPrice(),
            'original_price' => (float) $this->prix,
            'promo'          => $this->promoPercent(),
            'own_promotion'  => (int) $this->promotion,
            'details'        => $this->details,
            'brand'          => $this->marque,
            'sub_category'   => $this->sous_categorie,
            'age_range'      => $this->tranche_age,
            'gallery'        => $this->whenLoaded('images', fn () => $this->images->sortBy('ordre_affichage')->values()->map(fn ($i) => ['id' => $i->id, 'url' => Product::urlImage($i->chemin_image)])),
            'variants'       => $this->whenLoaded('variants', fn () => $this->variants->map(fn ($v) => [
                'id'              => $v->id,
                'color'           => $v->couleur,
                'size'            => $v->sizeLabel(),
                'stock'           => $v->quantite_stock,
                'price'           => $this->finalPrice($v),
                'original_price'  => $this->basePrice($v),
                'prix'            => $v->prix,
                'taille'          => $v->taille,
                'volume_ml'       => $v->volume_ml,
                'poids_g'         => $v->poids_g,
                'quantite_pieces' => $v->quantite_pieces,
            ])),
            'loves'          => $this->when($this->loves_count !== null, fn () => (int) $this->loves_count),
            'rating'         => round((float) $this->note_moyenne, 1),
            'rating_count'   => (int) $this->nb_avis,
            'stock'          => $stock,
            'deleted'        => $this->trashed(),
            'in_stock'       => $stock > 0,
            'low_stock'      => $stock > 0 && $stock <= 5,
            'image'          => $this->image,
            'image_url'      => Product::urlImage($this->image),
        ];
    }
}
