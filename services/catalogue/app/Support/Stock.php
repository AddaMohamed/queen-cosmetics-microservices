<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

// Réservation dyal stock (saga dyal commande) : réserver, confirmer, libérer, expiration 10 min.
// statut : active (kat'expira) -> confirmee (b9at) ; liberee = stock rje3.
class Stock
{
    /**
     * Koulchi wla walou. Nafs reference = ma kan3awdouch nn9sou, illa ila tlgat (libérée wla expirée).
     *
     * @param  array<int, array{produit_id:int, variante_id:?int, quantite:int}>  $lignes
     * @return ?array{message:string, produit_id:int}  null = réservé ; sinon 3lach la
     */
    public static function reserve(string $reference, array $lignes): ?array
    {
        // Nafs produit f jouj stoura = majmou3. Tartib tabt bach jouj commandes ma y blokiwch b3diyathom (deadlock).
        $demandes = [];
        foreach ($lignes as $l) {
            $cle = sprintf('%020d:%020d', $l['produit_id'], $l['variante_id'] ?? 0);
            $demandes[$cle] = [(int) $l['produit_id'], (int) ($l['variante_id'] ?? 0) ?: null, ($demandes[$cle][2] ?? 0) + (int) $l['quantite']];
        }
        ksort($demandes);

        DB::beginTransaction();
        try {
            self::verrouiller($reference);
            self::rendre($reference, expirees: true);
            $anciennes = DB::table('reservations_stock')->where('commande_reference', $reference);
            if ((clone $anciennes)->where('statut', '!=', 'liberee')->exists()) {
                DB::commit();

                return null;
            }
            $anciennes->delete();   // stock deja rje3 (échec wla expiration) : kan7ejzo mn jdid

            foreach ($demandes as [$produitId, $varianteId, $quantite]) {
                if ($refus = self::retirer($produitId, $varianteId, $quantite)) {
                    DB::rollBack();

                    return ['message' => $refus, 'produit_id' => $produitId];
                }
                DB::table('reservations_stock')->insert([
                    'commande_reference' => $reference,
                    'produit_id'         => $produitId,
                    'variante_id'        => $varianteId,
                    'quantite'           => $quantite,
                ]);
            }
            DB::commit();

            return null;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /** false = réservation ma kaynach, tlgat wla salat lwe9t */
    public static function confirm(string $reference): bool
    {
        return DB::transaction(function () use ($reference) {
            self::verrouiller($reference);
            self::rendre($reference, expirees: true);   // la boucle mazal ma dazetch

            $statuts = DB::table('reservations_stock')->where('commande_reference', $reference)->pluck('statut');
            if ($statuts->isEmpty() || $statuts->contains('liberee')) {
                return false;
            }
            DB::table('reservations_stock')->where('commande_reference', $reference)->update(['statut' => 'confirmee']);

            return true;
        });
    }

    // Kayrje3 7ta li confirmee : commande refusée khassha trje3 stock
    public static function release(string $reference): void
    {
        DB::transaction(function () use ($reference) {
            self::verrouiller($reference);
            self::rendre($reference);
        });
    }

    /** @return int ch7al dyal réservations li salaw */
    public static function releaseExpired(): int
    {
        $references = DB::table('reservations_stock')->where('statut', 'active')->whereRaw('expire_le <= now()')
            ->distinct()->pluck('commande_reference');

        foreach ($references as $reference) {
            DB::transaction(function () use ($reference) {
                self::verrouiller($reference);
                self::rendre($reference, expirees: true);
            });
        }

        return $references->count();
    }

    // Verrou 3la reference 7ta l'fin dyal transaction : reserve / confirm / libérer wa7d mn b3d wa7d
    private static function verrouiller(string $reference): void
    {
        DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [strtolower($reference)]);
    }

    // UPDATE ... WHERE quantite_stock >= n : PostgreSQL kay7mi l'dernier article bo7do
    private static function retirer(int $produitId, ?int $varianteId, int $quantite): ?string
    {
        $produit = Product::find($produitId);
        if (! $produit) {
            return "Un produit de votre panier n'existe plus.";
        }
        $variantes = $produit->variants()->pluck('id');
        if ($varianteId && ! $variantes->contains($varianteId)) {
            return "Une option de « {$produit->nom} » n'existe plus.";
        }
        if (! $varianteId && $variantes->isNotEmpty()) {
            return "Choisissez une option pour « {$produit->nom} ».";
        }

        $ok = Product::whereKey($produitId)->where('quantite_stock', '>=', $quantite)->decrement('quantite_stock', $quantite);
        if ($ok && $varianteId) {
            $ok = ProductVariant::whereKey($varianteId)->where('quantite_stock', '>=', $quantite)->decrement('quantite_stock', $quantite);
        }

        return $ok ? null : "Stock insuffisant pour « {$produit->nom} ».";
    }

    private static function rendre(string $reference, bool $expirees = false): void
    {
        $lignes = DB::table('reservations_stock')->where('commande_reference', $reference)
            ->when($expirees, fn ($q) => $q->where('statut', 'active')->whereRaw('expire_le <= now()'),
                fn ($q) => $q->where('statut', '!=', 'liberee'))
            ->orderBy('produit_id')->orderBy('variante_id')->get();

        foreach ($lignes as $l) {
            // withTrashed : 7ta produit f corbeille kayrje3 lih stock
            Product::withTrashed()->whereKey($l->produit_id)->increment('quantite_stock', $l->quantite);
            if ($l->variante_id) {
                ProductVariant::whereKey($l->variante_id)->increment('quantite_stock', $l->quantite);
            }
            Product::withTrashed()->find($l->produit_id)?->syncVariantStock();   // variante tmss7at : total kayb9a s7i7
            DB::table('reservations_stock')->where('id', $l->id)->update(['statut' => 'liberee']);
        }
    }
}
