<?php

/*
 * Bus d'événements (Redis Streams) — voir contracts/events.md.
 *
 * - Ce service publie sur le flux  <prefixe><service>   (ex. queen.commandes)
 * - Il lit les flux des émetteurs listés dans `abonnements`, avec un groupe à son nom.
 * - Un événement est acquitté seulement après traitement ; un doublon est ignoré (evenements_traites).
 */
return [

    // Nom du service : nom du flux publié et du groupe de lecture. À changer après la copie.
    'service' => env('SERVICE_NOM', 'contenu'),

    'prefixe' => env('EVENEMENTS_PREFIXE', 'queen.'),

    // Émetteur => [type => classe qui implémente App\Evenements\Gestionnaire]
    'abonnements' => [
        'catalogue' => [
            'produit.modifie' => \App\Evenements\Gestionnaires\ProduitModifie::class,
            'produit.supprime' => \App\Evenements\Gestionnaires\ProduitSupprime::class,
        ],
    ],

    // Un message lu mais non acquitté depuis ce délai (ms) est repris (service redémarré en plein traitement).
    'reprise_apres_ms' => 60000,

    // Attente maximale d'un nouveau message (ms) dans une boucle de lecture.
    'attente_ms' => 5000,
];
