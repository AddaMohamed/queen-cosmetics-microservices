<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Reviews
{
    /** Crée ou remplace l'avis du client ; il repart en attente de validation. */
    public static function save(int $userId, array $product, array $author, int $note, ?string $comment): void
    {
        DB::transaction(function () use ($userId, $product, $author, $note, $comment) {
            self::lock($product['id']);
            $key = ['produit_id' => $product['id'], 'utilisateur_id' => $userId];
            $wasVisible = DB::table('avis_produits')->where($key)->where('est_approuve', true)->exists();
            DB::table('avis_produits')->updateOrInsert($key, [
                'produit_nom'  => $product['nom'],
                'auteur_nom'   => $author['nom'],
                'auteur_email' => $author['email'],
                'auteur_image' => $author['image'] ?? null,
                'note'         => $note,
                'commentaire'  => $comment,
                'est_approuve' => false,
                'date_avis'    => now(),
            ]);
            if ($wasVisible) {
                self::publishRating($product['id']);
            }
        });
    }

    /** Approuve ($approved = true), retire (false) ou supprime (null) un avis. False s'il n'existe pas. */
    public static function change(array $where, ?bool $approved = null): bool
    {
        return DB::transaction(function () use ($where, $approved) {
            $productId = DB::table('avis_produits')->where($where)->value('produit_id');
            if ($productId === null) {
                return false;
            }
            self::lock($productId);
            $query = DB::table('avis_produits')->where($where);
            if (! ($approved === null ? $query->delete() : $query->update(['est_approuve' => $approved]))) {
                return false;
            }
            self::publishRating($productId);

            return true;
        });
    }

    /** Événement d'un autre service. Reçu deux fois = appliqué une fois. */
    public static function apply(array $event): void
    {
        DB::transaction(function () use ($event) {
            if (! DB::table('evenements_traites')->insertOrIgnore(['event_id' => $event['id']])) {
                return;
            }
            $data = $event['data'];

            match ($event['type']) {
                'utilisateur.modifie' => self::renameAuthor($data),
                'utilisateur.anonymise', 'utilisateur.supprime' => self::forgetUser($data['utilisateur_id']),
                'produit.modifie' => DB::table('avis_produits')->where('produit_id', $data['produit_id'])->update(['produit_nom' => $data['nom']]),
                'produit.supprime' => DB::table('avis_produits')->where('produit_id', $data['produit_id'])->delete(),
                default => null,
            };
        });
    }

    private static function renameAuthor(array $data): void
    {
        $author = ['auteur_nom' => $data['nom'], 'auteur_email' => $data['email']];
        DB::table('avis_produits')->where('utilisateur_id', $data['utilisateur_id'])->update($author + ['auteur_image' => $data['image']]);
        DB::table('reclamations')->where('utilisateur_id', $data['utilisateur_id'])->update($author);
    }

    /** Avis effacés ; les réclamations restent, sans auteur. */
    private static function forgetUser(int $userId): void
    {
        // toujours verrouiller dans le même ordre
        foreach (DB::table('avis_produits')->where('utilisateur_id', $userId)->orderBy('produit_id')->pluck('produit_id') as $productId) {
            self::change(['produit_id' => $productId, 'utilisateur_id' => $userId]);
        }
        DB::table('reclamations')->where('utilisateur_id', $userId)
            ->update(['utilisateur_id' => null, 'auteur_nom' => null, 'auteur_email' => null]);
    }

    /** Un seul changement à la fois par produit, sinon la note publiée peut être fausse. */
    private static function lock(int $productId): void
    {
        DB::select('select pg_advisory_xact_lock(?)', [$productId]);
    }

    private static function publishRating(int $productId): void
    {
        $r = DB::table('avis_produits')->where('produit_id', $productId)->where('est_approuve', true)
            ->selectRaw('count(*) as n, coalesce(avg(note), 0) as moyenne')->first();
        Outbox::add('avis.note_changee', ['produit_id' => $productId, 'note_moyenne' => round((float) $r->moyenne, 2), 'nb_avis' => (int) $r->n]);
    }
}
