<?php

namespace Tests;

use App\Models\Product;

trait CreatesProducts
{
    protected function product(array $attrs = []): Product
    {
        return Product::create($attrs + [
            'nom'            => 'Rouge à lèvres',
            'categorie'      => 'Maquillage',
            'sous_categorie' => 'Lèvres',
            'marque'         => 'Queen',
            'prix'           => 100,
            'quantite_stock' => 10,
        ]);
    }
}
