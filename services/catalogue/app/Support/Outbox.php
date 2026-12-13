<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

// Outbox : kanktbou l'événement f la base, f nafs l'transaction m3a l'changement.
// Li kaysiftou l Redis (queen.catalogue) howa l'publisher dyal _modele.
class Outbox
{
    public static function add(string $type, array $data): void
    {
        DB::table('evenements_sortants')->insert(['type' => $type, 'donnees' => json_encode($data)]);
    }
}
