<?php

return [
    // Secret partagé entre services, envoyé aux services appelés
    'internal_token' => env('SERVICE_TOKEN'),
    'catalogue'      => ['url' => env('CATALOGUE_URL')],
    'identite'       => ['url' => env('IDENTITE_URL')],
];
