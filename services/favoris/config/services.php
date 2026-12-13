<?php

return [
    // Secret partagé entre services, envoyé au catalogue
    'internal_token' => env('SERVICE_TOKEN'),
    'catalogue'      => ['url' => env('CATALOGUE_URL')],
];
