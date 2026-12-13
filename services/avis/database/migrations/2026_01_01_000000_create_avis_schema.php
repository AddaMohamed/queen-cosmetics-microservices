<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Bloc queen_avis de docs/postgresql-microservices.sql. */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE avis_produits (
    id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    produit_id   bigint       NOT NULL,                  -- Catalogue
    produit_nom  varchar(100) NOT NULL,
    utilisateur_id bigint     NOT NULL,                  -- Identite
    auteur_nom   varchar(100) NOT NULL,
    auteur_email varchar(150) NOT NULL,
    auteur_image varchar(255),
    note         smallint     NOT NULL CHECK (note BETWEEN 1 AND 5),
    commentaire  varchar(1000),
    est_approuve boolean      NOT NULL DEFAULT false,
    date_avis    timestamptz  NOT NULL DEFAULT now(),
    UNIQUE (produit_id, utilisateur_id)
);
CREATE INDEX ON avis_produits (produit_id, date_avis DESC) WHERE est_approuve;
CREATE INDEX ON avis_produits (est_approuve, date_avis DESC);
CREATE INDEX ON avis_produits (utilisateur_id);

CREATE TABLE reclamations (
    id               bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    utilisateur_id   bigint,                             -- NULL apres suppression du compte
    auteur_nom       varchar(100),
    auteur_email     varchar(150),
    sujet            varchar(150)  NOT NULL,
    message          varchar(2000) NOT NULL,
    statut           text          NOT NULL DEFAULT 'Ouvert' CHECK (statut IN ('Ouvert','En cours','Resolu')),
    date_reclamation timestamptz   NOT NULL DEFAULT now()
);
CREATE INDEX ON reclamations (utilisateur_id);

CREATE TABLE evenements_sortants (
    id        uuid        PRIMARY KEY DEFAULT gen_random_uuid(),
    type      text        NOT NULL,          -- avis.note_changee {produit_id, note_moyenne, nb_avis}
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
        DB::unprepared('DROP TABLE IF EXISTS avis_produits, reclamations, evenements_sortants, evenements_traites');
    }
};
