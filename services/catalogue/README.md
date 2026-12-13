# catalogue (personne B)

Code de B seulement : B1 (migration), B2 (boutique) et B3 (`/manage/products`, `/internal/products`, `/internal/stats`, `produit.*`).
**Ne démarre pas seul** : il attend `services/_modele` (C2). Ensuite : copier `_modele` ici, puis garder ces fichiers
(dont `config/services.php`).

Ce dont le code a besoin dans `_modele` :
- routes de `routes/api.php` chargées avec `apiPrefix: ''` ;
- `routes/internal.php` chargé sous le préfixe `internal`, protégé par `X-Service-Token` (`services.internal_token`) ;
- alias de middleware `role:` qui lit `X-User-Id` / `X-User-Role` (401 sans utilisateur, 403 mauvais rôle) ;
- erreurs en JSON sur `api/*` et `internal/*` ;
- publication de `evenements_sortants` sur `queen.catalogue`, champ Redis `event` ;
- `APP_URL` = adresse de la Gateway (URL des images) ;
- PostgreSQL, base `queen_catalogue` ;
- `/health` (fait partie de C2).

Variables à ajouter à `.env.example` (par C) : `SERVICE_TOKEN`, `MEDIAS_URL`, `COMMANDES_URL`.
`MEDIAS_URL` / `COMMANDES_URL` vides + `APP_ENV=local` = réponses simulées.

À décider par l'équipe :
- `GET /internal/products/commandes?ids=` (PROPOSITION), utilisée par la suppression définitive ;
- la réduction des publicités et le champ `buyers` de la fiche ne sont couverts par aucun contrat.
