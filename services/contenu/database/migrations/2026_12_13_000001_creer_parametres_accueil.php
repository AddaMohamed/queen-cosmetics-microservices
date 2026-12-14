<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/* Réglages des sections de l'accueil (une seule ligne, comme parametres_theme). */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE parametres_accueil (
                id      bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                valeurs jsonb NOT NULL DEFAULT '{}'::jsonb
            );
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS parametres_accueil;');
    }
};
