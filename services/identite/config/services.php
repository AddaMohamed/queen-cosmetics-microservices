<?php

return [
    // Secret partagé entre services pour les routes /internal (vide = tout est refusé)
    'internal_token' => env('SERVICE_TOKEN'),
    'commandes'      => ['url' => env('COMMANDES_URL')],
    'medias'         => ['url' => env('MEDIAS_URL')],
];
