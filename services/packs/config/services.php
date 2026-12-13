<?php

return [

    // Appels entre services (/internal/*) : jeton partagé et délai maximum (secondes).
    'interne' => [
        'token' => env('SERVICE_TOKEN', ''),
        'delai' => 3,
    ],

    // Les services li packs kay3ayt lihom.
    // URL khawya + APP_ENV=local = jawab simulé.
    'catalogue' => ['url' => env('CATALOGUE_URL')],
    'medias'    => ['url' => env('MEDIAS_URL')],

];
