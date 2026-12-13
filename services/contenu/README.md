# Service `contenu` (port 8007)

Vitrine du site : publicités, barres du haut (avantages, annonce promo, marque), liens Service, apparence (thème) et logo.
Copié de `services/_modele`. Contrat : `contracts/openapi/contenu.yaml`. Mêmes routes, champs et messages que le projet actuel.

| Route | Accès |
|---|---|
| `GET /api/advertisements` `/api/top-bars` `/api/service-links` `/api/theme` | public |
| `POST/DELETE /api/admin/advertisements[/{id}]` (multipart) | `admin` |
| `GET /api/admin/top-bars` · `POST/PUT/DELETE /api/admin/usps[/{id}]` · `…/promos[/{id}]` | `admin` |
| `PUT /api/admin/header` · `PUT /api/admin/service-links` | `admin` |
| `PUT/DELETE /api/admin/theme` · `POST/DELETE /api/admin/theme/logo` | `admin` |

Aucune route `/internal/*` : les autres services n'appellent pas `contenu`.

## Dépendances

- **medias** (`POST/DELETE /internal/medias`) : images des publicités et logo. Seul le nom du fichier est gardé en base ;
  l'URL est `APP_URL` + `/images/<fichier>` (`APP_URL` = adresse de la Gateway). Remplacer ou supprimer une publicité, ou le logo,
  supprime l'ancien fichier (si `medias` est en panne, l'action de l'admin réussit quand même : l'échec est seulement journalisé).
  Un envoi qui échoue donne `503 « Service des images indisponible. »`.
- **catalogue** (`GET /internal/products?ids=`) : vérifie qu'un `produit_id` existe et n'est pas en corbeille (`422 « Produit introuvable. »`),
  et copie son nom dans `produit_nom`. Catalogue en panne : `503`. Délai maximum de ces appels : 3 secondes.
- **Événements reçus** (flux `queen.catalogue`) : `produit.modifie` met `produit_nom` à jour ; `produit.supprime`
  (suppression définitive) vide `produit_id` et `produit_nom` (comme `ON DELETE SET NULL` aujourd'hui). `contenu` n'émet aucun événement.

## À savoir

- **Réduction d'une publicité et prix du produit** : aujourd'hui le prix d'un produit tient compte de la réduction de sa publicité.
  Aucun contrat ne transmet cette réduction au catalogue (voir `contracts/events-B.md`, « Manques du plan ») : rien n'est inventé ici.
- Le logo est plus strict que `medias` (JPG/PNG/WEBP, 2 Mo, 4000 px) : vérifié dans `contenu` avant l'envoi.
- `app/Evenements/Outbox.php` est gardé : le consommateur s'en sert pour nommer les flux. `contenu` n'écrit jamais d'événement
  (pas de table `evenements_sortants`).
- Limite d'envoi d'images : 30 par minute et par utilisateur (compteurs dans Redis, préfixe `contenu-`).

## Tests

```bash
docker compose run --rm -e APP_KEY=base64:$(openssl rand -base64 32) contenu php artisan test
```

PostgreSQL et Redis réels ; `medias` et `catalogue` sont simulés. Les tests tournent sur `queen_contenu_test` (jamais sur la base de dev :
`phpunit.xml` force la base dans `$_SERVER`, car Laravel lit `$_SERVER` avant `$_ENV`, et `TestCase` refuse toute base sans `_test`).
