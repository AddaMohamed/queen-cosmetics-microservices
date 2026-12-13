<?php

namespace App\Evenements;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Enregistre un événement à publier, DANS la transaction du changement :
 *
 *   DB::transaction(function () use ($commande) {
 *       $commande->update(['statut' => 'Acceptee']);
 *       Outbox::enregistrer('commande.acceptee', ['commande_id' => $commande->id, 'reference' => $commande->reference]);
 *   });
 *
 * La commande `evenements:publier` l'envoie ensuite sur Redis.
 */
class Outbox
{
    public static function enregistrer(string $type, array $data): string
    {
        $id = (string) Str::uuid();

        DB::table('evenements_sortants')->insert([
            'id' => $id,
            'type' => $type,
            'donnees' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR),
        ]);

        return $id;
    }

    public static function flux(?string $service = null): string
    {
        return config('evenements.prefixe').($service ?? config('evenements.service'));
    }
}
