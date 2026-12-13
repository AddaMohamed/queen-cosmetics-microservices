# catalogue (personne B)

Code de B seulement : étapes B1 (migration) et B2 (liste, fiche, suggestions, catégories).
**Ne démarre pas seul** : il attend `services/_modele` (C2). Ensuite : copier `_modele` ici, puis garder ces fichiers.

Ce dont le code a besoin dans `_modele` :
- routes de `routes/api.php` chargées avec `apiPrefix: ''` ;
- `APP_URL` = adresse de la Gateway (URL des images) ;
- PostgreSQL, base `queen_catalogue` ;
- `/health` (fait partie de C2).

À décider par l'équipe : la réduction des publicités et le champ `buyers` de la fiche ne sont couverts par aucun contrat.
