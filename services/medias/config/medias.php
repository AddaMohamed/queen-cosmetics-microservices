<?php

/*
 * Règles du projet actuel (FormRequest + ImageUploader) : JPG, PNG, WEBP ou GIF, 3 Mo, 6000 px.
 * Les autres formats (SVG, PHP, HTML...) sont refusés d'après le CONTENU du fichier, pas son extension.
 */
return [

    // Dossier des images (volume Docker en production). Servi par GET /images/{fichier}.
    'dossier' => env('MEDIAS_DOSSIER', storage_path('app/images')),

    // Types acceptés => extension du fichier enregistré (l'extension envoyée par le client est ignorée).
    'types' => [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ],

    'taille_max_ko' => 3072,

    'dimension_max' => 6000,
];
