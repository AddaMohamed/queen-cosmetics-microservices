<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Bloc « queen_catalogue » de docs/postgresql-microservices.sql, recopié tel quel. */
// Migration : katsawb les tables f la base mli kandirou "php artisan migrate".
// up() = sawb, down() = msa7.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
-- pg_trgm : extension dyal PostgreSQL bach l'recherche f smiya tkoun serb3a
CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- Table principale dyal les produits
CREATE TABLE produits (
    id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom            varchar(100)  NOT NULL,
    categorie      varchar(50),
    sous_categorie varchar(100),
    marque         varchar(100),
    details        text,
    tranche_age    varchar(50),
    prix           numeric(10,2) NOT NULL CHECK (prix >= 0),
    promotion      smallint      NOT NULL DEFAULT 0 CHECK (promotion BETWEEN 0 AND 90),
    quantite_stock integer       NOT NULL DEFAULT 0 CHECK (quantite_stock >= 0),
    image          varchar(255),
    -- copies mises a jour par les evenements avis.* et favori.*
    note_moyenne   numeric(3,2)  NOT NULL DEFAULT 0 CHECK (note_moyenne BETWEEN 0 AND 5),
    nb_avis        integer       NOT NULL DEFAULT 0 CHECK (nb_avis >= 0),
    nb_favoris     integer       NOT NULL DEFAULT 0 CHECK (nb_favoris >= 0),
    cree_le        timestamptz   NOT NULL DEFAULT now(),
    supprime_le    timestamptz                    -- corbeille
);
CREATE INDEX ON produits (categorie, sous_categorie) WHERE supprime_le IS NULL;
CREATE INDEX ON produits (note_moyenne DESC, nb_avis DESC, id DESC) WHERE supprime_le IS NULL;
CREATE INDEX ON produits USING gin (nom gin_trgm_ops);
CREATE INDEX ON produits USING gin (marque gin_trgm_ops);

-- Les variantes. ON DELETE CASCADE : ila tmsa7 produit b merra, variantes kaymchiw m3ah
CREATE TABLE variantes_produits (
    id              bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    produit_id      bigint  NOT NULL REFERENCES produits(id) ON DELETE CASCADE,
    sku             varchar(100) UNIQUE,
    couleur         varchar(50),
    taille          varchar(20),
    volume_ml       integer CHECK (volume_ml > 0),
    poids_g         integer CHECK (poids_g > 0),
    quantite_pieces integer CHECK (quantite_pieces > 0),
    prix            numeric(10,2) CHECK (prix >= 0),  -- NULL = prix du produit
    quantite_stock  integer NOT NULL DEFAULT 0 CHECK (quantite_stock >= 0)
);
CREATE INDEX ON variantes_produits (produit_id);

-- Les images dyal galerie
CREATE TABLE images_produits (
    id              bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    produit_id      bigint       NOT NULL REFERENCES produits(id) ON DELETE CASCADE,
    chemin_image    varchar(255) NOT NULL,
    est_principale  boolean      NOT NULL DEFAULT false,
    ordre_affichage integer      NOT NULL DEFAULT 0
);
CREATE INDEX ON images_produits (produit_id, ordre_affichage);
CREATE UNIQUE INDEX une_image_principale ON images_produits (produit_id) WHERE est_principale;

-- Stock reserve pour une commande : permet d'annuler si la commande echoue (saga)
-- Stock li m7jouz l commande (ghadi nst3mlouh f B6). Kaysali mn b3d 10 d9ay9
CREATE TABLE reservations_stock (
    id                 bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    commande_reference uuid        NOT NULL,
    produit_id         bigint      NOT NULL REFERENCES produits(id) ON DELETE CASCADE,
    variante_id        bigint      REFERENCES variantes_produits(id) ON DELETE SET NULL,
    quantite           integer     NOT NULL CHECK (quantite > 0),
    statut             text        NOT NULL DEFAULT 'active' CHECK (statut IN ('active','confirmee','liberee')),
    cree_le            timestamptz NOT NULL DEFAULT now(),
    expire_le          timestamptz NOT NULL DEFAULT now() + interval '10 minutes'
);
CREATE INDEX ON reservations_stock (commande_reference);
CREATE INDEX ON reservations_stock (expire_le) WHERE statut = 'active';

-- Outbox : événements li khasshom ytsiftou l les services lokhrin (B3)
CREATE TABLE evenements_sortants (
    id        uuid        PRIMARY KEY DEFAULT gen_random_uuid(),
    type      text        NOT NULL,          -- produit.modifie, produit.supprime
    donnees   jsonb       NOT NULL,
    cree_le   timestamptz NOT NULL DEFAULT now(),
    publie_le timestamptz
);
CREATE INDEX ON evenements_sortants (cree_le) WHERE publie_le IS NULL;
-- Les événements li deja tkhdmou, bach ma ytkhdmouch jouj mrat (B9)
CREATE TABLE evenements_traites (event_id uuid PRIMARY KEY, traite_le timestamptz NOT NULL DEFAULT now());

SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS evenements_traites, evenements_sortants, reservations_stock, images_produits, variantes_produits, produits CASCADE');
    }
};
