<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Bloc queen_favoris de docs/postgresql-microservices.sql. */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE favoris (
    utilisateur_id bigint      NOT NULL,                 -- Identite
    produit_id     bigint      NOT NULL,                 -- Catalogue
    date_ajout     timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (utilisateur_id, produit_id)
);
CREATE INDEX ON favoris (produit_id);

CREATE TABLE evenements_sortants (
    id        uuid        PRIMARY KEY DEFAULT gen_random_uuid(),
    type      text        NOT NULL,          -- favori.compte_change {produit_id, nb_favoris}
    donnees   jsonb       NOT NULL,
    cree_le   timestamptz NOT NULL DEFAULT now(),
    publie_le timestamptz
);
CREATE INDEX ON evenements_sortants (cree_le) WHERE publie_le IS NULL;
CREATE TABLE evenements_traites (event_id uuid PRIMARY KEY, traite_le timestamptz NOT NULL DEFAULT now());
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS favoris, evenements_sortants, evenements_traites');
    }
};
