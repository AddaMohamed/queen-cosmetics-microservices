<?php

namespace App\Support;

// /cart/check : panier f navigateur, hna kan3awdou n7sbou taman w stock (CartService d'ancien)
class Panier
{
    public const MAX_LIGNES = 30;
    public const MAX_QTE    = 20;

    public static function lines(array $items): array
    {
        $out = ['lines' => [], 'total' => 0.0, 'count' => 0, 'warnings' => []];

        $wanted = [];
        foreach ($items as $it) {
            $id = (int) ($it['id'] ?? 0);
            $q  = (int) ($it['quantity'] ?? 0);
            $packId = (int) ($it['pack_id'] ?? 0);
            if ($packId > 0 && $q > 0) {
                $key = 'pack:'.$packId;
            } elseif ($id > 0 && $q > 0) {
                $key = $id.':'.(int) ($it['variant_id'] ?? 0);
            } else {
                continue;
            }
            $wanted[$key] = min(self::MAX_QTE, ($wanted[$key] ?? 0) + $q);
        }
        if (count($wanted) > self::MAX_LIGNES) {
            $wanted = array_slice($wanted, 0, self::MAX_LIGNES, true);
            $out['warnings'][] = 'Panier limité à '.self::MAX_LIGNES.' produits différents.';
        }
        if (! $wanted) {
            return $out;
        }

        $packIds = $ids = [];
        foreach (array_keys($wanted) as $k) {
            if (str_starts_with($k, 'pack:')) {
                $packIds[] = (int) substr($k, 5);
            } else {
                $ids[] = (int) explode(':', $k)[0];
            }
        }
        $packs = Services::packs($packIds);
        foreach ($packs as $pack) {
            array_push($ids, ...array_column($pack['produits'], 'produit_id'));
        }
        $produits = Services::products($ids);

        foreach ($wanted as $key => $qte) {
            if (str_starts_with($key, 'pack:')) {
                $pack = $packs[(int) substr($key, 5)] ?? null;
                if (! $pack || ! $pack['est_actif']) {
                    $out['warnings'][] = "Un pack n'est plus disponible et a été retiré du panier.";
                    continue;
                }
                $contenu = Article::packContent($pack, $produits);
                $stock = $contenu ? min(array_map(fn ($c) => intdiv((int) $c[0]['quantite_stock'], max(1, $c[1])), $contenu)) : 0;
                if ($stock <= 0) {
                    $out['warnings'][] = "« {$pack['nom']} » n'est plus disponible : retiré du panier.";
                    continue;
                }
                if ($qte > $stock) {
                    $qte = $stock;
                    $out['warnings'][] = "Quantité de « {$pack['nom']} » ajustée au stock disponible ({$stock}).";
                }
                $out['lines'][] = [
                    'pack_id'   => $pack['id'],
                    'name'      => $pack['nom'],
                    'image_url' => Article::imageUrl($pack['image'] ?? null),
                    'price'     => (float) $pack['prix_promo'],
                    'quantity'  => $qte,
                    'stock'     => $stock,
                    'subtotal'  => round($pack['prix_promo'] * $qte, 2),
                    'products'  => array_map(fn ($c) => ['id' => $c[0]['id'], 'name' => $c[0]['nom'], 'image_url' => Article::imageUrl($c[0]['image']), 'quantity' => $c[1]], $contenu),
                ];
                $out['total'] += $pack['prix_promo'] * $qte;
                $out['count'] += $qte;
                continue;
            }

            [$id, $variantId] = array_map('intval', explode(':', $key));
            $p = $produits[$id] ?? null;
            if (! $p || $p['supprime']) {
                $out['warnings'][] = "Un produit n'existe plus et a été retiré du panier.";
                continue;
            }
            $v = $variantId ? Article::variant($p, $variantId) : null;
            if (($variantId && ! $v) || (! $v && $p['variantes'])) {
                $out['warnings'][] = "Choisissez à nouveau une option pour « {$p['nom']} » : retiré du panier.";
                continue;
            }
            $stock = (int) ($v ? $v['quantite_stock'] : $p['quantite_stock']);
            if ($stock <= 0) {
                $out['warnings'][] = "« {$p['nom']} » n'est plus disponible : retiré du panier.";
                continue;
            }
            if ($qte > $stock) {
                $qte = $stock;
                $out['warnings'][] = "Quantité de « {$p['nom']} » ajustée au stock disponible ({$stock}).";
            }

            $prix = Article::finalPrice($p, $v);
            $out['lines'][] = [
                'id'             => $p['id'],
                'variant_id'     => $v['id'] ?? null,
                'variant_color'  => $v['couleur'] ?? null,
                'variant_size'   => $v ? Article::sizeLabel($v) : null,
                'name'           => $p['nom'],
                'category'       => $p['categorie'],
                'image_url'      => Article::imageUrl($p['image']),
                'price'          => $prix,
                'original_price' => Article::basePrice($p, $v),
                'promo'          => (int) $p['promotion'],
                'quantity'       => $qte,
                'stock'          => $stock,
                'subtotal'       => round($prix * $qte, 2),
            ];
            $out['total'] += $prix * $qte;
            $out['count'] += $qte;
        }
        $out['total'] = round($out['total'], 2);

        return $out;
    }
}
