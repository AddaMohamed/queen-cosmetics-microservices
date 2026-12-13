<?php

return [

    // Appels entre services (/internal/*) : jeton partagé et délai maximum (secondes).
    'interne' => [
        'token' => env('SERVICE_TOKEN', ''),
        'delai' => 3,
    ],

    // Adresses des autres services dans le réseau Docker (voir REGLES-IA.md pour les ports).
    'medias' => ['url' => env('MEDIAS_URL', 'http://medias:8009')],
    'catalogue' => ['url' => env('CATALOGUE_URL', 'http://catalogue:8004')],

];
