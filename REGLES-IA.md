# QUEEN Cosmetics — règles pour l’IA

À lire en entier avant toute modification.

## Règles

1. Tu travailles pour UNE personne (A, B ou C). Demande laquelle si ce n’est pas dit. Tu ne modifies que ses dossiers et ses pages.
2. Avant de coder, lis `contracts/`. Une route, un champ ou un événement qui n’y est pas n’existe pas : propose la modification du contrat, ne l’invente pas.
3. Un contrat se modifie dans une branche séparée, approuvée par les personnes qui l’utilisent, AVANT le code.
4. Jamais de connexion à la base d’un autre service, jamais de clé étrangère ni de jointure entre services. On passe par `/internal/...` ou par un événement.
5. Aucun code partagé entre services. Le squelette `services/_modele` est copié, pas importé.
6. Reprends la logique du projet actuel (contrôleurs, services, FormRequest, tests) au lieu de la réinventer. L’ancien projet est en lecture seule.
7. Les URL publiques, les noms de champs JSON et les messages restent ceux du projet actuel.
8. Ne change ni la pile technique, ni les ports, ni les versions, et n’ajoute aucune dépendance sans accord de l’équipe.
9. Toute modification de base passe par une nouvelle migration du service. Ne modifie jamais une migration déjà fusionnée.
10. Aucun secret dans git. Toute nouvelle variable est ajoutée à `.env.example` (par C).
11. Chaque route a un test (succès, refus de rôle, donnée invalide). Une tâche est finie seulement quand les tests passent et que tu as montré leur résultat.
12. Une tâche = une branche `a/...`, `b/...` ou `c/...` = une pull request petite, relue par un autre membre. Jamais de push direct sur `main`.

## Pile technique

| Sujet | Choix |
|---|---|
| Services | Laravel 12, PHP 8.3, Sanctum (Identité seulement) |
| Base | PostgreSQL 17, une base par service |
| Bus | Redis Streams |
| Gateway | Nginx avec `auth_request` |
| Frontend | Next.js 16 (copie du projet actuel) |
| Exécution | Docker Compose ; tests PHPUnit sur PostgreSQL |

## Dossiers et propriétaires

```
queen-ms/
  REGLES-IA.md        CLAUDE.md et AGENTS.md (une ligne : lire REGLES-IA.md)
  docker-compose.yml  .env.example                      (C)
  gateway/            nginx.conf                        (C)
  contracts/          openapi/<service>.yaml  events.md (ensemble)
  services/identite/  favoris/  avis/                   (A)
  services/catalogue/ packs/    commandes/              (B)
  services/contenu/   finances/ medias/                 (C)
  services/_modele/   squelette copié par chaque service (C)
  frontend/           chaque page a un seul propriétaire
```

## Ports

| Conteneur | Port | Accès |
|---|---|---|
| `frontend` | 3000 | exposé |
| `gateway` | 8000 | exposé, seule porte de l’API |
| `identite` | 8001 | interne |
| `favoris` | 8002 | interne |
| `avis` | 8003 | interne |
| `catalogue` | 8004 | interne |
| `packs` | 8005 | interne |
| `commandes` | 8006 | interne |
| `contenu` | 8007 | interne |
| `finances` | 8008 | interne |
| `medias` | 8009 | interne |
| `postgres` / `redis` | 5432 / 6379 | internes |

## Conventions

- Identifiants entiers ; dates ISO 8601 en UTC ; montants en nombres (MAD).
- Statuts inchangés : `En attente`, `Acceptee`, `Refusee`, `Livree` ; paiement `Non paye`, `Paye`.
- Erreurs au format Laravel : `{"message": "...", "errors": {"champ": ["..."]}}` avec 401, 403, 404, 409, 422, 429.
- La Gateway vérifie le jeton puis ajoute `X-User-Id` et `X-User-Role`. Elle ÉCRASE ces en-têtes s’ils viennent du client. Chaque service vérifie le rôle avec ces en-têtes.
- Routes `/internal/*` : refusées par la Gateway depuis l’extérieur et protégées par l’en-tête `X-Service-Token`.
- Appel interne : délai maximum 3 secondes ; en cas d’échec, réponse 503 claire.

## Routage de la Gateway

| Chemin | Service |
|---|---|
| `/api/auth/*` `/api/profile*` `/api/admin/users*` | identite |
| `/api/favorites*` `/api/products/{id}/favorite` | favoris |
| `/api/products/{id}/reviews*` `/api/reports` `/api/admin/reviews*` `/api/admin/reports` | avis |
| `/api/products*` (le reste) `/api/categories` `/api/manage/products*` | catalogue |
| `/api/packs*` `/api/manage/packs*` | packs |
| `/api/cart/check` `/api/orders` `/api/notifications*` `/api/manage/orders*` | commandes |
| `/api/advertisements` `/api/top-bars` `/api/service-links` `/api/theme` `/api/admin/{advertisements,top-bars,usps,promos,header,service-links,theme}*` | contenu |
| `/api/admin/finances` `/api/admin/dashboard` | finances |
| `/images/*` | medias |

## API internes

| Service | Route | Réponse |
|---|---|---|
| identite | `GET /internal/auth/introspect` (Bearer) | 200 + en-têtes `X-User-Id`, `X-User-Role` ; sinon 401 |
| identite | `GET /internal/users/{id}` | `{id, nom, email, image, role}` |
| catalogue | `GET /internal/products?ids=1,2` | `[{id, nom, image, prix, promotion, quantite_stock, supprime, variantes:[{id, couleur, taille, volume_ml, poids_g, quantite_pieces, prix, quantite_stock}]}]` |
| catalogue | `POST /internal/stock/reservations` `{reference, lignes:[{produit_id, variante_id, quantite}]}` | 201 ; 409 `{message, produit_id}` ; tout ou rien ; même `reference` = même résultat |
| catalogue | `POST /internal/stock/reservations/{reference}/confirm` | 204 |
| catalogue | `DELETE /internal/stock/reservations/{reference}` | 204 |
| packs | `GET /internal/packs?ids=1,2` | `[{id, nom, prix_promo, est_actif, produits:[{produit_id, quantite}]}]` |
| commandes | `GET /internal/users/commandes?ids=1,2` | `{"1": {"total": 3, "en_cours": 1}}` (absent = 0) |
| medias | `POST /internal/medias` (fichier, nom) · `DELETE /internal/medias/{fichier}` | 201 `{fichier, url}` · 204 |
| catalogue | `GET /internal/stats` | `{total, rupture, faible, unites}` |
| commandes | `GET /internal/stats` | `{par_statut, total}` |
| identite | `GET /internal/stats` | `{roles, total}` |

## Événements

Champ Redis `event` contenant l’enveloppe : `{"id": "uuid", "type": "...", "version": 1, "occurred_at": "...", "data": {...}}`. Un flux Redis par émetteur (`queen.commandes`), un groupe par service abonné. L’événement est acquitté seulement après traitement.

| Type | Émetteur | Champs de `data` | Abonnés |
|---|---|---|---|
| `commande.creee` | commandes | `commande_id, reference, client_id, client_nom, client_email, total, statut, date_commande` | finances |
| `commande.acceptee` | commandes | `commande_id, reference` | finances |
| `commande.refusee` | commandes | `commande_id, reference` | finances, catalogue |
| `commande.livree` | commandes | `commande_id, reference` | finances |
| `produit.modifie` | catalogue | `produit_id, nom` | avis, contenu |
| `produit.supprime` | catalogue | `produit_id` | packs, avis, favoris, contenu |
| `avis.note_changee` | avis | `produit_id, note_moyenne, nb_avis` | catalogue |
| `favori.compte_change` | favoris | `produit_id, nb_favoris` | catalogue |
| `utilisateur.modifie` | identite | `utilisateur_id, nom, email, image` | avis |
| `utilisateur.anonymise` | identite | `utilisateur_id, nom, email` | commandes, finances, avis, favoris |
| `utilisateur.supprime` | identite | `utilisateur_id` | avis, favoris |

## Frontend

Le frontend reste **une seule application** Next.js (copie de l’actuelle) dans `frontend/`. Il ne parle qu’à la Gateway : `NEXT_PUBLIC_API_URL=http://localhost:8000` (navigateur) et `API_INTERNAL_URL=http://gateway:8000` (serveur Next dans Docker), déjà pris en charge par le code actuel.

| Personne | Pages | Composants et fichiers |
|---|---|---|
| A | `/` `/products` `/products/[id]` `/packs` `/packs/[id]` `/login` `/register` `/profile` `/profile/favorites` `/profile/report` | `ProductCard`, `ProductsBrowser`, `PackCard`, `PacksSection`, `AuthShell`, `authStore` |
| B | `/gestion/*` `/cart` `/checkout` `/profile/orders` `/admin/produits` `/admin/packs` `/admin/commandes` | `cartStore`, `ProductsTable`, `products-table/`, `PacksManager`, `packs-manager/`, `PacksTable`, `OrdersTable`, `orders-table/` |
| C | Les autres pages `/admin/*` | Fichiers communs : `app/layout.jsx`, `globals.css`, `components/ui/`, `lib/api.js`, `lib/serverApi.js`, navbar, footer, `StaffShell` ; et tout composant non cité |

- Un fichier commun se modifie par une petite pull request, relue par C.
- Le CSS d’une nouvelle page va dans son propre module CSS, pas dans `globals.css`.
- Si l’API d’un autre n’est pas prête, utiliser une réponse simulée conforme au contrat, puis la supprimer.
- Chaque service qui renvoie des images définit `APP_URL=http://localhost:8000` (adresse de la Gateway), sinon les images ne s’affichent pas.

## Plan par personne

### Personne A — CLIENT : Identité, Favoris, Avis & Réclamations

- [ ] A1. Copier `_modele` vers `identite` ; migration = bloc `queen_identite` du SQL — fini quand : `/health` répond et la migration passe
- [ ] A2. Inscription, connexion, `me`, déconnexion, blocage après 5 échecs — fini quand : Tests verts ; connexion via la Gateway
- [ ] A3. `/internal/auth/introspect` (avec C) et `/internal/users/{id}` — fini quand : La Gateway bloque sans jeton et transmet le rôle
- [ ] A4. Profil, photo (via Médias), adresse, suppression et anonymisation, `/admin/users`, événements `utilisateur.*`, `/internal/stats` (la route `/internal/users/commandes` de B est simulée en attendant) — fini quand : Tests verts ; événements visibles dans Redis
- [ ] A5. Pages `/login` `/register` `/profile` — fini quand : Parcours complet dans le navigateur
- [ ] A6. Pages `/` `/products` `/products/[id]` `/packs` `/packs/[id]` — fini quand : Elles affichent les données de B et C
- [ ] A7. Service `favoris` + `/profile/favorites` + `favori.compte_change` — fini quand : Le compteur du produit se met à jour
- [ ] A8. Service `avis` : avis, modération, réclamations, `avis.note_changee`, écoute `utilisateur.*` et `produit.*` ; page `/profile/report` — fini quand : La note du produit change après approbation
- [ ] A9. Tests du parcours client de bout en bout — fini quand : Visiteur puis client : tout passe

### Personne B — RESPONSABLES : Catalogue, Packs, Commandes

- [ ] B1. Copier `_modele` vers `catalogue` ; migration = bloc `queen_catalogue` — fini quand : `/health` répond et la migration passe
- [ ] B2. Liste, fiche, suggestions, catégories, variantes, images — fini quand : Tests verts ; `GET /api/products` via la Gateway
- [ ] B3. `/manage/products` (créer, modifier, corbeille, restaurer), `/internal/products`, `/internal/stats`, `produit.*` — fini quand : Seul le bon rôle peut écrire
- [ ] B4. Service `packs` + `/internal/packs` — fini quand : Tests verts
- [ ] B5. Pages `/gestion/produits` `/gestion/packs` `/admin/produits` `/admin/packs` — fini quand : Le responsable gère tout depuis le navigateur
- [ ] B6. Réservation de stock (réserver, confirmer, libérer, expiration 10 min) — fini quand : Test : deux commandes sur le dernier article, une seule réussit
- [ ] B7. Service `commandes` : `/cart/check`, `POST /orders` avec `Idempotency-Key`, statuts, notifications, événements, `/internal/stats`, `/internal/users/commandes` — fini quand : Test : panne après réservation = stock rendu ; double envoi = une commande
- [ ] B8. Pages `/cart` `/checkout` `/profile/orders` `/gestion/commandes` `/admin/commandes` — fini quand : Commander puis traiter dans le navigateur
- [ ] B9. Écouter `commande.refusee`, `avis.note_changee`, `favori.compte_change`, `utilisateur.anonymise` — fini quand : Un événement envoyé deux fois ne change rien

### Personne C — ADMIN et infrastructure : Contenu, Finances, Médias, Gateway

- [ ] C1. Docker Compose : PostgreSQL (création des 8 bases), Redis, Nginx, `.env.example` — fini quand : `docker compose up` démarre chez les 3
- [ ] C2. `services/_modele` : Laravel, lecture de `X-User-Id/Role`, `X-Service-Token`, outbox, consommateur avec inbox, `/health`, un test. A et B attendent cette étape. — fini quand : A et B copient le modèle et il fonctionne
- [ ] C3. `nginx.conf` selon la table de routage ; copie du frontend actuel — fini quand : Le frontend ne parle qu’au port 8000
- [ ] C4. Service `medias` (formats et tailles actuels ; SVG et PHP refusés) — fini quand : Envoi et affichage d’une image
- [ ] C5. Service `contenu` : publicités, barres, thème, logo ; écoute `produit.*` — fini quand : Tests verts ; le site garde son apparence
- [ ] C6. Pages `/admin/publicites` `/admin/barres` `/admin/apparence`, navigation, pied de page — fini quand : L’admin gère tout depuis le navigateur
- [ ] C7. Service `finances` : écoute `commande.*` et `utilisateur.anonymise`, `/admin/finances` — fini quand : Commande livrée = paiement « Paye »
- [ ] C8. `/admin/dashboard` (appelle les 3 `/internal/stats`) ; pages `/admin` `/admin/finances` `/admin/utilisateurs` `/admin/avis` `/admin/reports` — fini quand : Chiffres identiques aux données
- [ ] C9. CI (tests de tous les services), HTTPS, sauvegardes PostgreSQL, déploiement — fini quand : Un clone neuf démarre et passe la CI
