<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Favorites
{
    /** Ajoute ou retire. @return array{favorite:bool, loves:int} */
    public static function toggle(int $userId, int $productId): array
    {
        return DB::transaction(function () use ($userId, $productId) {
            self::lock($productId);
            $key = ['utilisateur_id' => $userId, 'produit_id' => $productId];
            $removed = DB::table('favoris')->where($key)->delete() > 0;
            if (! $removed) {
                DB::table('favoris')->insert($key);
            }

            return ['favorite' => ! $removed, 'loves' => self::publishCount($productId)];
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

            if (in_array($event['type'], ['utilisateur.anonymise', 'utilisateur.supprime'], true)) {
                $mine = DB::table('favoris')->where('utilisateur_id', $data['utilisateur_id']);
                // toujours verrouiller dans le même ordre
                foreach ((clone $mine)->orderBy('produit_id')->pluck('produit_id') as $productId) {
                    self::lock($productId);
                    (clone $mine)->where('produit_id', $productId)->delete();
                    self::publishCount($productId);
                }
            } elseif ($event['type'] === 'produit.supprime') {
                DB::table('favoris')->where('produit_id', $data['produit_id'])->delete();
            }
        });
    }

    /** Un seul changement à la fois par produit, sinon le compteur publié peut être faux. */
    private static function lock(int $productId): void
    {
        DB::select('select pg_advisory_xact_lock(?)', [$productId]);
    }

    private static function publishCount(int $productId): int
    {
        $count = DB::table('favoris')->where('produit_id', $productId)->count();
        Outbox::add('favori.compte_change', ['produit_id' => $productId, 'nb_favoris' => $count]);

        return $count;
    }
}
