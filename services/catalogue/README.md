# catalogue (personne B)

Copie de `services/_modele` (C2) + code de B : B1 (migration) et B2 (liste, fiche, suggestions, catégories). Port 8004.

Différence avec `_modele` : le champ Redis s'appelle `event` (contrats, services de A), pas `evenement`.

Tests : `docker compose run --rm catalogue php artisan test` (bloc `catalogue` à ajouter dans `docker-compose.yml` par C).

À décider par l'équipe : la réduction des publicités et le champ `buyers` de la fiche ne sont couverts par aucun contrat.
