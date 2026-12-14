<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sections de l'accueil (table « parametres_accueil », une seule ligne) */
class HomeSetting extends Model
{
    protected $table = 'parametres_accueil';
    public $timestamps = false;

    protected $fillable = ['valeurs'];

    public const DEFAULTS = [
        'services_visible'     => true,
        'services'             => [
            ['title' => 'Livraison offerte', 'text' => 'Sur chaque commande'],
            ['title' => 'Paiement à la livraison', 'text' => 'En espèces, à la remise du colis'],
            ['title' => 'Suivi sur le site', 'text' => 'Depuis votre compte'],
            ['title' => 'Contact avec le livreur', 'text' => 'Il vous appelle avant de passer'],
        ],
        'spotlight_visible'    => true,
        'spotlight_label'      => 'Le mieux noté',
        'spotlight_product_id' => null,   // null = le mieux noté, choisi automatiquement
        'spotlight_color'      => '#f1f1f3',
        'reviews_visible'      => true,
        'reviews_title'        => 'Ce que nos clients en disent',
        'brands_visible'       => true,
        'brands'               => null,   // null = les marques des produits du catalogue
    ];

    protected function casts(): array
    {
        return ['valeurs' => 'array'];
    }

    public static function current(): array
    {
        $saved = array_intersect_key(static::first()?->valeurs ?? [], self::DEFAULTS);

        return array_replace(self::DEFAULTS, $saved);
    }

    public static function store(array $data): void
    {
        $row = static::first() ?? new static();
        $row->valeurs = array_replace(self::current(), $data);
        $row->save();
    }
}
