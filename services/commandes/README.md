# Service `commandes` (port 8006)

Panier, commandes, suivi des statuts. Routes : `contracts/openapi/commandes.yaml`.

## Passer une commande

1. `POST /api/orders` avec `Idempotency-Key` (uuid) : même clé = même commande (200), clé en cours = 409.
2. Lecture de `identite`, `packs`, `catalogue` (3 s max, sinon 503).
3. Réservation du stock chez `catalogue` (référence = clé de la commande).
4. Enregistrement, événement `commande.creee`, puis confirmation de la réservation.

Un échec après la réservation la libère. Si le service s'arrête au milieu, elle expire seule après 10 minutes.

## Événements

Publie `commande.*` ; `catalogue` rend le stock sur `commande.refusee`.
Reçoit `utilisateur.anonymise` : nom et e-mail remplacés sur les commandes (l'adresse de livraison reste).

## Variables

`IDENTITE_URL`, `CATALOGUE_URL`, `PACKS_URL`, `APP_URL` (adresse de la Gateway, pour les images).

## À faire par les autres

- **C, `docker-compose.yml`** : ajouter ce service sur le modèle des autres, avec `PORT: 8006`, `DB_*` de
  `queen_commandes` et les trois adresses ci-dessus.
- **B8** : le frontend doit envoyer `Idempotency-Key` et en changer quand le panier change.

## Tests

```bash
docker compose run --rm -e APP_KEY=base64:$(openssl rand -base64 32) commandes php artisan test
```
