<?php

namespace App\Support;

use App\Evenements\Outbox;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Saga dyal commande : réserver stock (catalogue) -> enregistrer -> confirmer.
 * Ay échec mn b3d réservation = stock kayrje3. Ila service tay7 f wst, réservation katsali f 10 min.
 */
class PasserCommande
{
    /**
     * @param  array<int, array>  $items
     * @param  array{nom:string, telephone:string, ville:string, adresse:string}  $livraison
     */
    public static function run(int $clientId, string $reference, array $items, array $livraison): Order
    {
        $client = Services::user($clientId);
        [$lignes, $total] = self::lines($items);

        $stock = [];
        foreach ($lignes as $l) {
            $cle = $l['produit_id'].':'.$l['variante_id'];
            $stock[$cle] = ['produit_id' => $l['produit_id'], 'variante_id' => $l['variante_id'], 'quantite' => ($stock[$cle]['quantite'] ?? 0) + $l['quantite']];
        }

        Services::release($reference);   // reste d'une tentative précédente avec la même clé
        Services::reserve($reference, array_values($stock));

        try {
            return DB::transaction(function () use ($clientId, $reference, $client, $lignes, $total, $livraison) {
                $order = Order::create([
                    'reference'     => $reference,
                    'client_id'     => $clientId,
                    'client_nom'    => $client['nom'],
                    'client_email'  => $client['email'],
                    'total'         => $total,
                    'nom_livraison' => $livraison['nom'],
                    'telephone'     => $livraison['telephone'],
                    'ville'         => $livraison['ville'],
                    'adresse'       => $livraison['adresse'],
                ])->refresh();
                $order->items()->createMany($lignes);
                $order->logStatus($clientId);
                Outbox::enregistrer('commande.creee', [
                    'commande_id'   => $order->id,
                    'reference'     => $order->reference,
                    'client_id'     => $order->client_id,
                    'client_nom'    => $order->client_nom,
                    'client_email'  => $order->client_email,
                    'total'         => $order->total,
                    'statut'        => $order->statut,
                    'date_commande' => $order->date_commande->toIso8601String(),
                ]);
                Services::confirm($reference);   // khra 7aja : ila fchlat, commande kamla kat'annulla

                return $order;
            });
        } catch (Throwable $e) {
            Services::releaseQuietly($reference);
            throw $e;
        }
    }

    /** Lignes à enregistrer (prix figés) et total. @return array{0: array<int, array>, 1: float} */
    private static function lines(array $items): array
    {
        $wanted = $wantedPacks = [];
        foreach ($items as $it) {
            if (! empty($it['pack_id'])) {
                $wantedPacks[(int) $it['pack_id']] = ($wantedPacks[(int) $it['pack_id']] ?? 0) + (int) $it['quantity'];
                continue;
            }
            $key = (int) $it['id'].':'.(int) ($it['variant_id'] ?? 0);
            $wanted[$key] = ($wanted[$key] ?? 0) + (int) $it['quantity'];
        }

        $packs = Services::packs(array_keys($wantedPacks));
        $ids = array_map(fn ($k) => (int) explode(':', $k)[0], array_keys($wanted));
        foreach ($packs as $pack) {
            array_push($ids, ...array_column($pack['produits'], 'produit_id'));
        }
        $produits = Services::products($ids);

        $lignes = [];
        $total  = 0.0;
        $ligne  = fn (array $p, ?array $v, int $qte, float $prix, ?array $pack = null) => [
            'produit_id'    => $p['id'],
            'variante_id'   => $v['id'] ?? null,
            'pack_id'       => $pack['id'] ?? null,
            'nom_produit'   => $p['nom'],
            // « couleur|taille » : une seule colonne dans le SQL
            'nom_variante'  => $v ? $v['couleur'].'|'.Article::sizeLabel($v) : null,
            'nom_pack'      => $pack['nom'] ?? null,
            'image_produit' => $p['image'],
            'quantite'      => $qte,
            'prix_unitaire' => $prix,
        ];

        // Pack : prix unique, réparti sur ses produits au prorata du prix
        foreach ($wantedPacks as $packId => $qte) {
            $pack = $packs[$packId] ?? null;
            $contenu = $pack ? Article::packContent($pack, $produits) : [];
            if (! $pack || ! $pack['est_actif'] || ! $contenu) {
                self::refuse("Un pack de votre panier n'est plus disponible.");
            }
            $poids = array_map(fn ($c) => (float) $c[0]['prix'] * $c[1], $contenu);
            $somme = array_sum($poids) ?: 1;
            $cents = (int) round($pack['prix_promo'] * $qte * 100);
            $reste = $cents;
            foreach ($contenu as $i => [$p, $parPack]) {
                if ($p['variantes']) {
                    self::refuse("« {$pack['nom']} » n'est plus disponible.");
                }
                $part = $i === count($contenu) - 1 ? $reste : (int) floor($cents * $poids[$i] / $somme);
                $reste -= $part;
                $unites = $parPack * $qte;
                $lignes[] = $ligne($p, null, $unites, round($part / $unites / 100, 2), $pack);
            }
            $total += $pack['prix_promo'] * $qte;
        }

        foreach ($wanted as $key => $qte) {
            [$id, $variantId] = array_map('intval', explode(':', $key));
            $p = $produits[$id] ?? null;
            if (! $p || $p['supprime']) {
                self::refuse("Un produit de votre panier n'existe plus.");
            }
            $v = $variantId ? Article::variant($p, $variantId) : null;
            if ($variantId && ! $v) {
                self::refuse("Une option de « {$p['nom']} » n'existe plus.");
            }
            if (! $v && $p['variantes']) {
                self::refuse("Choisissez une option pour « {$p['nom']} ».");
            }
            $prix     = Article::finalPrice($p, $v);
            $lignes[] = $ligne($p, $v, $qte, $prix);
            $total   += $prix * $qte;
        }

        return [$lignes, round($total, 2)];
    }

    private static function refuse(string $message): never
    {
        throw ValidationException::withMessages(['items' => $message]);
    }
}
