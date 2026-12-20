<?php

namespace App\Support;

// Calculs 3la produit li ja mn catalogue (nafs logique d'ancien Product / Pack)
class Article
{
    public static function variant(array $produit, int $id): ?array
    {
        return collect($produit['variantes'])->firstWhere('id', $id);
    }

    // Taman 9bel promo : dyal variante ila kan, sinon dyal produit
    public static function basePrice(array $produit, ?array $variante = null): float
    {
        return (float) ($variante['prix'] ?? $produit['prix']);
    }

    public static function finalPrice(array $produit, ?array $variante = null): float
    {
        $base = self::basePrice($produit, $variante);
        $pc = (int) $produit['promotion'];

        return $pc > 0 ? round($base * (100 - $pc) / 100, 2) : $base;
    }

    public static function sizeLabel(array $variante): ?string
    {
        $parts = array_filter([
            $variante['taille'],
            $variante['volume_ml'] ? "{$variante['volume_ml']} ml" : null,
            $variante['poids_g'] ? "{$variante['poids_g']} g" : null,
            $variante['quantite_pieces'] ? "{$variante['quantite_pieces']} pcs" : null,
        ]);

        return $parts ? implode(' · ', $parts) : null;
    }

    public static function imageUrl(?string $fichier): ?string
    {
        return $fichier ? rtrim((string) config('app.url'), '/').'/images/'.$fichier : null;
    }

    /**
     * Les produits dyal pack li mazal kaynin (corbeille = ma kaybanch, b7al l'ancien).
     *
     * @return array<int, array{0:array, 1:int}> [produit, quantite]
     */
    public static function packContent(array $pack, array $produits): array
    {
        $contenu = [];
        foreach ($pack['produits'] as $l) {
            $p = $produits[$l['produit_id']] ?? null;
            if ($p && ! $p['supprime']) {
                $contenu[] = [$p, (int) $l['quantite']];
            }
        }

        // Un produit manquant : le pack entier est indisponible (jamais plein prix pour moins de produits)
        return count($contenu) === count($pack['produits']) ? $contenu : [];
    }
}
