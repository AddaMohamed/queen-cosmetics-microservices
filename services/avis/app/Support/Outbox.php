<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** À appeler dans la même transaction que le changement ; « php artisan events:publish » envoie ensuite sur Redis. */
class Outbox
{
    public static function add(string $type, array $data): void
    {
        // clock_timestamp() et non now() : l'ordre suit les écritures, pas le début des transactions
        DB::table('evenements_sortants')->insert([
            'type' => $type, 'donnees' => json_encode($data), 'cree_le' => DB::raw('clock_timestamp()'),
        ]);
    }
}
