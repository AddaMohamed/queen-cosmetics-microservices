# packs (personne B)

Copie de `services/_modele` (C2) + B4 : `/api/packs`, `/api/manage/packs`, `/internal/packs`, écoute de `produit.supprime`. Port 8005.

Différences avec `_modele` :
- packs ne publie aucun événement : pas de `evenements:publier` ni de table `evenements_sortants` ;
- cache sur fichier (pas de table `cache`) ; limites d'envoi PHP relevées (Dockerfile) : Laravel refuse lui-même les images de plus de 3 Mo ;
- `phpunit.xml` : lignes `<server>`, sinon les tests lancés dans Docker effacent la vraie base au lieu de `queen_packs_test`.

Variables : `CATALOGUE_URL`, `MEDIAS_URL` (vides + `APP_ENV=local` = réponses simulées).

Tests : `docker compose run --rm packs php artisan test` (bloc `packs` à ajouter dans `docker-compose.yml` par C).
