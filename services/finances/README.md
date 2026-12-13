# Service `finances` (port 8008)

Paiements à la livraison et page `/admin/finances` de QUEEN Cosmetics.
Copié de `services/_modele`. Contrat : `contracts/openapi/finances.yaml`. Mêmes champs et mêmes calculs
que `FinanceService` du projet actuel (le frontend ne change pas).

## Routes

| Route | Rôle | Réponse |
|---|---|---|
| `GET /api/admin/finances?filter=` | admin | `{summary, days (14), payments, filter}` ; `filter` = `paye`, `encaisser` ou rien |
| `GET /api/admin/dashboard` | admin | `{products, orders, orders_total, roles, users_total, finance}` ; 503 si catalogue, commandes ou identite ne répond pas en 3 s |
| `GET /health` | (Docker) | base et Redis ; non exposée par la Gateway |

Aucune route `/internal/*`.

Le tableau de bord (C8) lit `GET /internal/stats` de `catalogue`, `commandes` et `identite` (en parallèle, `X-Service-Token`, 3 s
maximum chacun) et y ajoute le résumé des finances : les chiffres sont ceux des services propriétaires, rien n'est copié ni mis en cache.
`finances` ne lit jamais leurs bases.

## Données

Table `paiements` de `docs/postgresql-microservices.sql` : une ligne par commande, copiée depuis les événements.
Pour les paiements, `finances` n'appelle aucun service et ne lit jamais la base de `commandes` ni d'`identite`.

| Événement reçu | Effet |
|---|---|
| `commande.creee` (flux `queen.commandes`) | paiement « Non paye », méthode « Livraison » ; même `commande_id` deux fois = rien ne change |
| `commande.acceptee` | statut « Acceptee » (depuis « En attente ») |
| `commande.refusee` | statut « Refusee » (depuis « En attente » ou « Acceptee ») |
| `commande.livree` | statut « Livree » et paiement **« Paye »** (`paye_le` rempli) |
| `utilisateur.anonymise` (flux `queen.identite`) | `client_nom` et `client_email` remplacés pour ce client |

Les transitions sont celles du projet actuel (`Order::TRANSITIONS`). Un changement impossible (livrée sans être acceptée,
acceptée après un refus) ou pour une commande inconnue est ignoré et écrit dans le journal. `finances` n'émet aucun événement.
`app/Evenements/Outbox.php` est gardé : le consommateur s'en sert pour nommer les flux.

## Tests

```bash
docker compose run --rm -e APP_KEY=base64:$(openssl rand -base64 32) finances php artisan test
```

PostgreSQL et Redis réels. Les tests tournent sur `queen_finances_test` (jamais sur la base de dev :
`phpunit.xml` force la base et `TestCase` refuse une base sans `_test`).
