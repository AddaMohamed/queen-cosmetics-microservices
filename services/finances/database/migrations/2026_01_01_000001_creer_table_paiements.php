<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Table paiements de docs/postgresql-microservices.sql (section 5. Finances).
 * Remplie par les événements commande.* : aucune clé étrangère (commande_id et client_id viennent d'autres services).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE paiements (
                id              bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                commande_id     bigint        NOT NULL UNIQUE,
                client_id       bigint        NOT NULL,
                client_nom      varchar(100)  NOT NULL,
                client_email    varchar(150)  NOT NULL,
                statut_commande text          NOT NULL CHECK (statut_commande IN ('En attente','Acceptee','Refusee','Livree')),
                date_commande   timestamptz   NOT NULL,
                montant         numeric(10,2) NOT NULL CHECK (montant >= 0),
                methode         varchar(50)   NOT NULL DEFAULT 'Livraison',
                statut          text          NOT NULL DEFAULT 'Non paye' CHECK (statut IN ('Non paye','Paye')),
                paye_le         timestamptz
            );
            CREATE INDEX ON paiements (date_commande DESC, id DESC);
            CREATE INDEX ON paiements (statut, statut_commande);
            CREATE INDEX ON paiements (client_id);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS paiements;');
    }
};
