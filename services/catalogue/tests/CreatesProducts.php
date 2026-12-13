<?php

namespace Tests;

use App\Models\Product;

// Aide l les tests : kaysawb produit b qiyam par défaut.
// Mital : $this->product(['prix' => 200]) kaybdl ghir taman.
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
