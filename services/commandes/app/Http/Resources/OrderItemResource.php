<?php

namespace App\Http\Resources;

use App\Support\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        [$couleur, $taille] = explode('|', $this->nom_variante ?? '|', 2);

        return [
            'product_id'    => $this->produit_id,
            'id'            => $this->id,
            'name'          => $this->nom_produit,
            'pack_name'     => $this->nom_pack,
            'variant_color' => $couleur ?: null,
            'variant_size'  => $taille ?: null,
            'image_url'     => Article::imageUrl($this->image_produit),
            'quantity'      => (int) $this->quantite,
            'unit_price'    => (float) $this->prix_unitaire,
            'subtotal'      => round($this->quantite * $this->prix_unitaire, 2),
        ];
    }
}
