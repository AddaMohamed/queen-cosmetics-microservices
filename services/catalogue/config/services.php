<?php

// Les adresses dyal les services lokhrin li catalogue kay3ayt lihom (mn .env).
// URL khawya + APP_ENV=local = jawab simulé (7ta ywjd service).
return [
    'medias'         => ['url' => env('MEDIAS_URL')],
    'commandes'      => ['url' => env('COMMANDES_URL')],
    // Mot de passe mshtarak bin les services (header X-Service-Token)
    'internal_token' => env('SERVICE_TOKEN'),
];
