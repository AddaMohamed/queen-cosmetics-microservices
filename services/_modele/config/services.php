<?php

return [

    // Appels entre services (/internal/*) : jeton partagé et délai maximum (secondes).
    'interne' => [
        'token' => env('SERVICE_TOKEN', ''),
        'delai' => 3,
    ],

];
