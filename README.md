# QUEEN Micro Service — partie de la personne A

| Service | État |
|---|---|
| `services/identite` (port 8001) | fait, 20 tests |
| `services/favoris` (8002) | à faire |
| `services/avis` (8003) | à faire |

## Lancer identite

Il faut PHP 8.2+, Composer, PostgreSQL 14+ (bases `queen_identite` et `queen_identite_test`), extension `pdo_pgsql`.

```powershell
cd services/identite
composer install
copy .env.example .env      # remplir DB_PASSWORD et SERVICE_TOKEN
php artisan key:generate
php artisan migrate
php artisan test
php artisan serve --port=8001
php artisan events:publish  # autre terminal ; demande Redis et l'extension phpredis
```

Tant que `COMMANDES_URL` et `MEDIAS_URL` sont vides et `APP_ENV=local`, ces services sont simulés
(aucune commande, l'image n'est pas enregistrée).

## À prévoir avec l'équipe

- B : `GET /internal/users/commandes?ids=` -> `{"<id>": {"total": n, "en_cours": n}}`
- C : `POST /internal/medias`, `DELETE /internal/medias/{fichier}`, Gateway, Docker, `services/_modele`
  (ce service a été écrit sans le modèle : à aligner quand il existera).
