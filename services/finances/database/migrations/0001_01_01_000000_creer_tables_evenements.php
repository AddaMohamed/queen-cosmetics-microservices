<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Table du bus (docs/postgresql-microservices.sql) : finances REÇOIT des événements (commande.*, utilisateur.anonymise)
 * mais n'en publie aucun, donc seulement evenements_traites (inbox).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE evenements_traites (
                event_id  uuid        PRIMARY KEY,
                traite_le timestamptz NOT NULL DEFAULT now()
            );
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS evenements_traites;');
    }
};
