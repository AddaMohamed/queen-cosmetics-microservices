<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdvertisementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->titre,
            'reduction'    => (int) $this->reduction,
            'image_url'    => $this->image ? rtrim((string) config('app.url'), '/').'/images/'.$this->image : null,
            'product_id'   => $this->produit_id,
            'product_name' => $this->produit_nom,
        ];
    }
}
