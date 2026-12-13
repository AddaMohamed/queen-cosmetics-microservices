<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Bloc « queen_packs » de docs/postgresql-microservices.sql, recopié tel quel. */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE packs (
    id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom           varchar(150)  NOT NULL,
    description   text,
    image         varchar(255),
    prix_promo    numeric(10,2) NOT NULL CHECK (prix_promo >= 0),
    est_actif     boolean       NOT NULL DEFAULT true,
    couleur_fond  varchar(20)   NOT NULL DEFAULT '#735A65',
    couleur_texte varchar(20)   NOT NULL DEFAULT '#FFFFFF',
    texte_bouton  varchar(40)   NOT NULL DEFAULT 'Voir le pack',
    date_creation timestamptz   NOT NULL DEFAULT now()
);

-- Chmen produits f koul pack. produit_id ghir raqm : les produits f base dyal catalogue, donc ma kaynach clé étrangère
CREATE TABLE pack_produit (
    pack_id    bigint   NOT NULL REFERENCES packs(id) ON DELETE CASCADE,
    produit_id bigint   NOT NULL,                       -- Catalogue
    quantite   smallint NOT NULL DEFAULT 1 CHECK (quantite BETWEEN 1 AND 20),
    PRIMARY KEY (pack_id, produit_id)
);
CREATE INDEX ON pack_produit (produit_id);
-- Les événements li deja tkhdmou, bach ma ytkhdmouch jouj mrat
CREATE TABLE evenements_traites (event_id uuid PRIMARY KEY, traite_le timestamptz NOT NULL DEFAULT now());
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS evenements_traites, pack_produit, packs CASCADE');
    }
};
