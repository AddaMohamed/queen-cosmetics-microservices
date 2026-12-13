<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** À appeler dans la même transaction que le changement ; « php artisan events:publish » envoie ensuite sur Redis. */
class Outbox
{
    public static function add(string $type, array $data): void
    {
        DB::table('evenements_sortants')->insert(['type' => $type, 'donnees' => json_encode($data)]);
    }
}
