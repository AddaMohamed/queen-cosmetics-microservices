<?php

return [

    // Appels entre services (/internal/*) : jeton partagé et délai maximum (secondes).
    // finances n'appelle aucun service pour ses paiements (événements) ; seul le tableau de bord lit les /internal/stats.
    'interne' => [
        'token' => env('SERVICE_TOKEN', ''),
        'delai' => 3,
    ],

    // Adresses des autres services dans le réseau Docker (voir REGLES-IA.md pour les ports).
    'catalogue' => ['url' => env('CATALOGUE_URL', 'http://catalogue:8004')],
    'commandes' => ['url' => env('COMMANDES_URL', 'http://commandes:8006')],
    'identite' => ['url' => env('IDENTITE_URL', 'http://identite:8001')],

];
