<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Bloc « queen_commandes » de docs/postgresql-microservices.sql, recopié tel quel. */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE commandes (
    id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    reference     uuid          NOT NULL UNIQUE,         -- cle d'idempotence envoyee par le client
    client_id     bigint        NOT NULL,                -- Identite
    client_nom    varchar(100)  NOT NULL,
    client_email  varchar(150)  NOT NULL,
    total         numeric(10,2) NOT NULL CHECK (total >= 0),
    statut        text          NOT NULL DEFAULT 'En attente'
                  CHECK (statut IN ('En attente','Acceptee','Refusee','Livree')),
    statut_vu     text          CHECK (statut_vu IN ('En attente','Acceptee','Refusee','Livree')),
    nom_livraison varchar(100)  NOT NULL,
    telephone     varchar(20)   NOT NULL,
    ville         varchar(80)   NOT NULL,
    adresse       varchar(255)  NOT NULL,
    date_commande timestamptz   NOT NULL DEFAULT now()
);
CREATE INDEX ON commandes (client_id, date_commande DESC);
CREATE INDEX ON commandes (statut, date_commande DESC);

CREATE TABLE details_commandes (
    id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    commande_id   bigint        NOT NULL REFERENCES commandes(id) ON DELETE CASCADE,
    produit_id    bigint        NOT NULL,                -- Catalogue
    variante_id   bigint,                                -- Catalogue
    pack_id       bigint,                                -- Packs
    nom_produit   varchar(100)  NOT NULL,                -- copies figees a la commande
    nom_variante  varchar(150),
    nom_pack      varchar(150),
    image_produit varchar(255),
    quantite      integer       NOT NULL CHECK (quantite > 0),
    prix_unitaire numeric(10,2) NOT NULL CHECK (prix_unitaire >= 0)
);
CREATE INDEX ON details_commandes (commande_id);
CREATE INDEX ON details_commandes (produit_id);

CREATE TABLE historique_statuts (
    id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    commande_id bigint      NOT NULL REFERENCES commandes(id) ON DELETE CASCADE,
    statut      text        NOT NULL CHECK (statut IN ('En attente','Acceptee','Refusee','Livree')),
    par_id      bigint      NOT NULL,                    -- qui a change le statut
    change_le   timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX ON historique_statuts (commande_id, change_le);

CREATE TABLE evenements_sortants (
    id        uuid        PRIMARY KEY DEFAULT gen_random_uuid(),
    type      text        NOT NULL,          -- commande.creee, commande.acceptee, commande.refusee, commande.livree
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
        DB::unprepared('DROP TABLE IF EXISTS evenements_traites, evenements_sortants, historique_statuts, details_commandes, commandes CASCADE');
    }
};
