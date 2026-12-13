<?php

return [

    // Appels entre services (/internal/*) : jeton partagé et délai maximum (secondes).
    // finances n'appelle aucun service : tout arrive par les événements (voir contracts/openapi/finances.yaml).
    'interne' => [
        'token' => env('SERVICE_TOKEN', ''),
        'delai' => 3,
    ],

];
