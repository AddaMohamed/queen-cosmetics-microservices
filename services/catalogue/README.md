# catalogue (personne B)

Copie de `services/_modele` (C2) + code de B : B1 (migration), B2 (boutique) et B3 (`/manage/products`,
`/internal/products`, `/internal/stats`, `produit.*`). Port 8004.

Différences avec `_modele` : champ Redis `event` (contrats, services de A) au lieu de `evenement` ;
envois de fichiers jusqu'à 3 Mo par image (Dockerfile).

Variables : `MEDIAS_URL`, `COMMANDES_URL` (vides + `APP_ENV=local` = réponses simulées).

Tests : `docker compose run --rm catalogue php artisan test` (bloc `catalogue` à ajouter dans `docker-compose.yml` par C).

Stock (B6) : `POST /internal/stock/reservations`, `.../confirm`, `DELETE ...`. Une réservation non confirmée expire
après 10 minutes (`stock:liberer-expirees`, boucle de `docker/demarrer.sh`).

À décider par l'équipe :
- `GET /internal/products/commandes?ids=` (PROPOSITION), utilisée par la suppression définitive ;
- la réduction des publicités et le champ `buyers` de la fiche ne sont couverts par aucun contrat.
