# Squelette d'un service (`services/_modele`)

Laravel 12, PHP 8.3, PostgreSQL 17, Redis Streams. **Copié, jamais importé** (règle 5).
Ne rien ajouter ici qui soit propre à un service : le modèle se modifie par une PR de C.

## Ce qu'il fournit

| Besoin | Où |
|---|---|
| Utilisateur et rôle lus dans `X-User-Id` / `X-User-Role` (posés par la Gateway) | `app/Http/Middleware/UtilisateurPasserelle.php`, alias `role` |
| Routes `/internal/*` protégées par `X-Service-Token` | `JetonService`, alias `service.token`, `routes/interne.php` |
| `GET /health` (base + Redis) | `SanteController` |
| Publier un événement (outbox) | `Outbox::enregistrer($type, $data)` dans la transaction du changement |
| Envoi sur Redis | `php artisan evenements:publier` (lancé par `docker/demarrer.sh`) |
| Recevoir un événement (inbox, sans doublon, acquitté après traitement) | `config/evenements.php` + classe `Gestionnaire` |
| Réponses d'erreur JSON au format Laravel (401, 403, 404, 422) | `bootstrap/app.php` |
| Tests sur PostgreSQL | `phpunit.xml`, `tests/` |

## Copier pour un nouveau service (exemple : `identite`)

1. Copier le dossier : `services/_modele` → `services/identite`.
2. Remplacer `modele` par le nom du service dans :
   `.env.example`, `phpunit.xml` (`DB_DATABASE`, `SERVICE_NOM`), `config/evenements.php` (valeur par défaut), `composer.json` (`name`).
3. Dans `docker-compose.yml`, copier le bloc `modele` : nom, `build`, `PORT` (voir REGLES-IA.md), `SERVICE_NOM`,
   `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` ; retirer `profiles`.
4. Migration du service : le bloc `queen_<service>` de `docs/postgresql-microservices.sql`, dans une **nouvelle** migration.
   Dans `0001_..._creer_tables_evenements.php`, garder seulement la table utile : `evenements_sortants` si le service
   publie, `evenements_traites` s'il reçoit. Le bloc SQL du service contient déjà ces tables : ne pas les créer deux fois.
5. Supprimer l'exemple : `ExempleController`, `ExempleRequest`, `ExempleTest`, la route `/api/exemple` et `/internal/exemple`.
6. Pour recevoir un événement : écrire une classe `App\Evenements\Gestionnaires\...` qui implémente `Gestionnaire`
   (`traiter(array $data, array $evenement)`), puis la déclarer dans `config/evenements.php` :
   `'abonnements' => ['catalogue' => ['produit.supprime' => ProduitSupprime::class]]`.
7. Pour publier : `DB::transaction(fn () => ... Outbox::enregistrer('commande.acceptee', [...]))`.
   Les types et champs sont ceux de `REGLES-IA.md` / `contracts/events.md`, rien d'autre.

## Règles à respecter dans un gestionnaire

- Il doit pouvoir être rejoué sans effet double (l'inbox évite déjà les doublons exacts).
- S'il lève une exception, tout est annulé (y compris la ligne `evenements_traites`) et l'événement est repris après 60 s.
- Aucune requête vers la base d'un autre service : seulement `/internal/...` avec 3 s de délai maximum.

## Lancer les tests

```bash
docker compose up -d postgres redis
docker compose --profile modele run --rm -e APP_KEY=base64:$(openssl rand -base64 32) modele php artisan test
```

(Pour un vrai service : `docker compose run --rm <service> php artisan test`.)
Chaque test de route couvre : succès, refus de rôle, donnée invalide (règle 11) ; voir `tests/Feature/ExempleTest.php`.
