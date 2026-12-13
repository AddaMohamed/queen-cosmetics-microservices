<?php

/*
 * Bus d'événements (Redis Streams) — voir contracts/events.md.
 *
 * - Ce service publie sur le flux  <prefixe><service>   (finances ne publie rien)
 * - Il lit les flux des émetteurs listés dans `abonnements`, avec un groupe à son nom.
 * - Un événement est acquitté seulement après traitement ; un doublon est ignoré (evenements_traites).
 */
return [

    'service' => env('SERVICE_NOM', 'finances'),

    'prefixe' => env('EVENEMENTS_PREFIXE', 'queen.'),

    // Émetteur => [type => classe qui implémente App\Evenements\Gestionnaire]
    'abonnements' => [
        'commandes' => [
            'commande.creee' => \App\Evenements\Gestionnaires\CommandeCreee::class,
            'commande.acceptee' => \App\Evenements\Gestionnaires\CommandeAcceptee::class,
            'commande.refusee' => \App\Evenements\Gestionnaires\CommandeRefusee::class,
            'commande.livree' => \App\Evenements\Gestionnaires\CommandeLivree::class,
        ],
        'identite' => [
            'utilisateur.anonymise' => \App\Evenements\Gestionnaires\UtilisateurAnonymise::class,
        ],
    ],

    // Un message lu mais non acquitté depuis ce délai (ms) est repris (service redémarré en plein traitement).
    'reprise_apres_ms' => 60000,

    // Attente maximale d'un nouveau message (ms) dans une boucle de lecture.
    'attente_ms' => 5000,
];
