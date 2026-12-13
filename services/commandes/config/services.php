<?php

return [

    // Appels entre services (/internal/*) : jeton partagé et délai maximum (secondes).
    'interne' => [
        'token' => env('SERVICE_TOKEN', ''),
        'delai' => 3,
    ],

    'identite'  => ['url' => env('IDENTITE_URL')],
    'catalogue' => ['url' => env('CATALOGUE_URL')],
    'packs'     => ['url' => env('PACKS_URL')],

];
