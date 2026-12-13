<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/* Bloc « 8. Contenu / Vitrine » de docs/postgresql-microservices.sql (sans evenements_traites, déjà créée). */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE publicites (
                id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                titre       varchar(100) NOT NULL,
                image       varchar(255),
                reduction   smallint     NOT NULL DEFAULT 0 CHECK (reduction BETWEEN 0 AND 90),
                produit_id  bigint,
                produit_nom varchar(100)
            );

            CREATE TABLE annonces_promo (
                id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                texte         varchar(255) NOT NULL,
                lien          varchar(255),
                couleur_fond  varchar(20)  NOT NULL DEFAULT '#000000',
                couleur_texte varchar(20)  NOT NULL DEFAULT '#FFFFFF',
                date_debut    timestamptz,
                date_fin      timestamptz,
                est_actif     boolean      NOT NULL DEFAULT false,
                CHECK (date_fin >= date_debut)
            );

            CREATE TABLE usps (
                id              bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                icone           varchar(100),
                texte           varchar(255) NOT NULL,
                lien            varchar(255),
                ordre_affichage smallint     NOT NULL DEFAULT 0 CHECK (ordre_affichage BETWEEN 0 AND 999),
                est_actif       boolean      NOT NULL DEFAULT true
            );

            CREATE TABLE parametres_header (
                id            smallint     PRIMARY KEY DEFAULT 1 CHECK (id = 1),
                nom_marque    varchar(150) NOT NULL DEFAULT 'QUEEN-Cosmetics',
                couleur_fond  varchar(20)  NOT NULL DEFAULT '#000000',
                couleur_texte varchar(20)  NOT NULL DEFAULT '#D4AF37',
                est_actif     boolean      NOT NULL DEFAULT true
            );
            CREATE TABLE liens_service (
                id        smallint     PRIMARY KEY DEFAULT 1 CHECK (id = 1),
                whatsapp  varchar(255),
                facebook  varchar(255),
                instagram varchar(255),
                twitter   varchar(255),
                gmail     varchar(150)
            );
            CREATE TABLE parametres_theme (
                id      smallint PRIMARY KEY DEFAULT 1 CHECK (id = 1),
                valeurs jsonb    NOT NULL DEFAULT '{}' CHECK (jsonb_typeof(valeurs) = 'object')
            );
            INSERT INTO parametres_header DEFAULT VALUES;
            INSERT INTO liens_service DEFAULT VALUES;
            INSERT INTO parametres_theme DEFAULT VALUES;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS parametres_theme, liens_service, parametres_header, usps, annonces_promo, publicites;');
    }
};
