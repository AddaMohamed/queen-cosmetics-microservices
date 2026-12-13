<?php

namespace App\Http\Resources;

use App\Models\PackItem;
use App\Support\Catalogue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Même forme JSON que le projet actuel.
 *
 * @mixin \App\Models\Pack
 */
class PackResource extends JsonResource
{
    /** @param array<int, array> $products Réponse de Catalogue::products(), rangée par id */
    public function __construct($pack, private array $products)
    {
        parent::__construct($pack);
    }

    public function toArray(Request $request): array
    {
        // Ghir les items li catalogue kay3refhom
        $known = $this->items->filter(fn (PackItem $i) => isset($this->products[$i->produit_id]))->values();

        return [
            'id'          => $this->id,
            'name'        => $this->nom,
            'description' => $this->description,
            'image_url'   => $this->imageUrl($this->image),
            'price'       => $this->prix_promo,
            // value : ch7al ghadi ykhlles client ila chra koul produit bo7dou
            'value'       => round($known->sum(fn (PackItem $i) => Catalogue::finalPrice($this->products[$i->produit_id]) * $i->quantite), 2),
            'background'  => $this->couleur_fond,
            'color'       => $this->couleur_texte,
            'button'      => $this->texte_bouton,
            'active'      => $this->est_actif,
            'stock'       => $this->availableCount(),
            'products'    => $known->map(function (PackItem $i) {
                $p = $this->products[$i->produit_id];

                return [
                    'id'           => $p['id'],
                    'name'         => $p['nom'],
                    'brand'        => $p['marque'],
                    'category'     => $p['categorie'],
                    'sub_category' => $p['sous_categorie'],
                    'image_url'    => $this->imageUrl($p['image']),
                    'price'        => Catalogue::finalPrice($p),
                    'quantity'     => $i->quantite,
                ];
            }),
        ];
    }

    /**
     * Combien de packs peuvent être vendus avec le stock actuel.
     * Produit absent, en corbeille ou à variantes : 0 (sinon le pack se vendrait amputé).
     */
    // Mital : pack fih 2 Rouge (stock 5) w 1 Gloss (stock 9) -> min(5/2, 9/1) = 2 packs
    private function availableCount(): int
    {
        return (int) $this->items->map(function (PackItem $i) {
            $p = $this->products[$i->produit_id] ?? null;

            return ! $p || $p['supprime'] || $p['variantes'] ? 0 : intdiv(max(0, (int) $p['quantite_stock']), $i->quantite);
        })->min();
    }

    // Smiyat fichier -> lien kaml men la Gateway (APP_URL)
    private function imageUrl(?string $file): ?string
    {
        return $file ? rtrim((string) config('app.url'), '/').'/images/'.$file : null;
    }
}
