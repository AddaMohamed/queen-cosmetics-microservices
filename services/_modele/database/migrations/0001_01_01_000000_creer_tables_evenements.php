<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Tables du bus (docs/postgresql-microservices.sql) :
 * - evenements_sortants (outbox) : seulement si le service PUBLIE des événements ;
 * - evenements_traites  (inbox)  : seulement si le service EN REÇOIT.
 * Après la copie, supprimer la partie inutile, puis ajouter le bloc SQL du service
 * dans une nouvelle migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE evenements_sortants (
                id        uuid        PRIMARY KEY DEFAULT gen_random_uuid(),
                type      text        NOT NULL,
                donnees   jsonb       NOT NULL,
                cree_le   timestamptz NOT NULL DEFAULT now(),
                publie_le timestamptz
            );
            CREATE INDEX ON evenements_sortants (cree_le) WHERE publie_le IS NULL;

            CREATE TABLE evenements_traites (
                event_id  uuid        PRIMARY KEY,
                traite_le timestamptz NOT NULL DEFAULT now()
            );
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS evenements_traites; DROP TABLE IF EXISTS evenements_sortants;');
    }
};
