<?php

return [

    // Appels entre services (/internal/*) : jeton partagé et délai maximum (secondes).
    'interne' => [
        'token' => env('SERVICE_TOKEN', ''),
        'delai' => 3,
    ],

    // Les services li catalogue kay3ayt lihom.
    // URL khawya + APP_ENV=local = jawab simulé (7ta ywjd service).
    'medias'    => ['url' => env('MEDIAS_URL')],
    'commandes' => ['url' => env('COMMANDES_URL')],

];
