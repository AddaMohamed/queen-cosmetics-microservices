# QUEEN Cosmetics : ce que j'ai fait (tâches C1 à C9)

Je suis la personne C de l'équipe (A, B, C). Le projet : refaire QUEEN Cosmetics, un site de cosmétiques écrit
comme **une seule application Laravel**, en **microservices**.

## 1. L'idée générale (à dire en premier)

Au lieu d'une grosse application, il y a des petits services. Chacun :

- a **sa propre base PostgreSQL**, et ne lit jamais celle d'un autre (pas de jointure, pas de clé étrangère entre services) ;
- parle aux autres seulement par **`/internal/*`** (en-tête `X-Service-Token`, délai de 3 s, sinon erreur 503 claire)
  ou par des **événements** (Redis Streams) ;
- ne partage aucun code : le squelette `_modele` est **copié**, pas importé.

Pourquoi : si un service tombe, les autres continuent ; chacun se teste et se déploie seul ; un service ne peut pas
abîmer les données d'un autre.

Technologies : Laravel 12 (PHP 8.3), PostgreSQL 17, Redis 7, Nginx (Gateway), Next.js 16, Docker Compose.

| Service | Port | Rôle |
|---|---|---|
| frontend | 3000 | le site (Next.js) |
| gateway | 8000 | point d'entrée unique (Nginx) |
| identite | 8001 | comptes, connexion, rôles |
| favoris | 8002 | favoris |
| avis | 8003 | avis et signalements |
| catalogue | 8004 | produits, catégories, stock |
| packs | 8005 | packs de produits |
| commandes | 8006 | commandes |
| contenu | 8007 | publicités, barres, thème, logo |
| finances | 8008 | paiements, tableau de bord |
| medias | 8009 | images |

Mes dossiers : gateway, docker-compose, `services/_modele`, `contenu`, `finances`, `medias`, les pages `/admin/*`
du frontend et les fichiers communs du frontend.

## 2. Les tâches, une par une

### C1 : Docker Compose, PostgreSQL, Redis
- **Quoi** : `docker-compose.yml` et `.env.example`. PostgreSQL crée, pour chaque service, un rôle `queen_<service>`,
  une base `queen_<service>` et une base de test `queen_<service>_test`. Un service ne peut se connecter qu'à ses bases.
- **Pourquoi** : l'isolation des données est la règle n°1 des microservices. Les mots de passe sont dans `.env`
  (jamais dans git) ; `.env.example` liste les variables.
- **Preuve** : `docker compose up -d` démarre tout, `curl http://localhost:8000/health` répond.

### C2 : le squelette `services/_modele`
- **Quoi** : un service Laravel 12 vide que chaque service copie. Il contient :
  - **Outbox** : l'événement est écrit dans la base dans la même transaction que la donnée, puis publié sur Redis.
    On ne perd donc jamais un événement si le service plante entre les deux.
  - **Inbox** (table `evenements_traites`) : un événement reçu deux fois n'est traité qu'une fois (idempotence).
  - la lecture des en-têtes `X-User-*` (qui est connecté) et la vérification de `X-Service-Token`.
  - une **garde des tests** : un test refuse de tourner sur une base dont le nom ne finit pas par `_test`
    (un test vide la base, il ne doit jamais toucher la base de développement).

### C3 : Gateway Nginx et frontend
- **Quoi** : `gateway/nginx.conf` et la copie du frontend Next.js dans `frontend/`.
- **Gateway** : une seule porte d'entrée. Elle route chaque URL vers le bon service. Pour les routes protégées,
  elle utilise **`auth_request`** : Nginx demande à identite « ce jeton est-il valide ? » et, si oui, ajoute `X-User-*`
  avant de transmettre. Les services ne voient jamais le mot de passe ni le jeton.
  Elle gère aussi CORS, bloque `/internal/*` depuis l'extérieur (404) et renvoie les erreurs en JSON au format Laravel
  (401, 403, 404, 422, 429).
- **Frontend** : copie du site actuel, mêmes URLs et mêmes messages.

### C4 : service `medias`
- **Quoi** : enregistre et affiche les images (`/images/...` via la Gateway). Pas de base de données : les fichiers
  sont dans un volume Docker.
- **Pourquoi** : un seul endroit pour les images, utilisé par identite (avatars), catalogue, contenu...

### C5 : service `contenu`
- **Quoi** : publicités (carrousel de l'accueil), barres du haut, liens « Service », thème (couleurs, polices) et logo.
  Routes publiques pour afficher, routes admin (`role:admin`) pour modifier.

### C6 : pages admin (publicités, barres, apparence)
- **Quoi** : vérifiées **de bout en bout** : connexion admin, modification dans la page, résultat visible sur le site.
- **Corrections trouvées** : format JSON de `contenu` (`JsonResource::withoutWrapping`), limites d'envoi du logo.

### C7 : service `finances`
- **Quoi** : table `paiements`. Le service **n'appelle pas** commandes : il **écoute** des événements.
  - `commande.creee` crée un paiement « En attente » ;
  - `commande.acceptee`, `commande.refusee`, `commande.livree` changent son statut (livrée = **Paye**) ;
  - `utilisateur.anonymise` remplace le nom et l'email du client supprimé, le paiement reste (comptabilité).
  - Un passage de statut impossible est ignoré (ex. Refusée vers Livrée).
- Route admin `GET /api/admin/finances` : encaissé, à encaisser, 14 derniers jours, filtres.
- **Preuve** : 25 tests, dont un avec un vrai flux Redis ; et un essai réel : commande livrée = paiement Paye.

### C8 : `/api/admin/dashboard` et pages admin
- **Quoi** : finances appelle **en parallèle** `GET /internal/stats` de catalogue (produits, rupture),
  commandes (par statut) et identite (rôles), avec `X-Service-Token` et 3 s maximum chacun.
  Si l'un échoue : **503** « Statistiques indisponibles. Réessayez dans un instant. ».
- **Pourquoi** : rien n'est copié ni mis en cache, donc les chiffres sont toujours vrais ; et on ne lit jamais la base
  d'un autre service.
- **Frontend** : `/admin` et `/admin/finances` affichaient « Chargement… » sans fin en cas d'erreur. Maintenant :
  message + bouton « Réessayer », et l'erreur disparaît quand le service revient.
- **Preuve** : chiffres du tableau de bord = SQL direct sur 4 bases ; service commandes arrêté = 503 en 3 s ;
  relancé = les chiffres reviennent. 39 tests dans finances.

### C9 : CI, HTTPS, sauvegardes, déploiement
- **C9.1 CI** (`.github/workflows/ci.yml`, GitHub Actions) : à chaque PR et chaque push sur `main` :
  - un job par service (10), avec PostgreSQL et Redis réels ;
  - frontend : lint et tests ;
  - contrats OpenAPI : YAML valide ;
  - « pile » : démarre **tous** les services puis lance `scripts/verifier-pile.sh` (Gateway, routes publiques,
    401 sans jeton, `/internal` fermé, frontend).
  - `scripts/creer-env.sh` crée un `.env` avec des secrets aléatoires (CI et clone neuf).
  - Pourquoi : une PR qui casse quelque chose est visible avant la fusion.
- **C9.2 HTTPS** (`docker-compose.prod.yml`, `deploiement/Caddyfile`) : Caddy obtient et renouvelle seul les certificats
  Let's Encrypt. En production, seuls les ports 80 et 443 sont ouverts ; la Gateway et le frontend restent internes.
  Les services Laravel passent en `APP_ENV=production`.
- **C9.3 Sauvegardes** (`scripts/sauvegarder.sh`, `scripts/restaurer.sh`) : un `pg_dump` par base (sans les bases `_test`),
  relu avec `pg_restore -l` pour refuser un dump vide ; sauvegardes de plus de 14 jours supprimées. Essai de restauration :
  lignes supprimées puis retrouvées.
- **C9.4 Déploiement** : `deploiement/README.md`, pas à pas pour un serveur avec deux noms de domaine.
- **C9.5 Clone neuf** : `docker compose up --build --wait` sur `main` : 13 conteneurs sains, 14/14 vérifications,
  tests PHP des 10 services passés (contenu 107, catalogue 47, finances 39, medias 33, commandes 32, identite 21,
  modele 16, packs 15, favoris 9, avis 8) et frontend (lint, 45 tests).
- **Corrigé au passage** : bloc `commandes` manquant dans le compose ; `COMMANDES_URL` pour identite (sans elle, un client
  avec des commandes était supprimé au lieu d'être anonymisé) ; healthcheck PostgreSQL en TCP (les services démarraient
  avant la fin de l'initialisation de la base).

## 3. Façon de travailler
Une tâche = une branche `c/...` = une petite pull request relue par un autre membre. Jamais de push direct sur `main`.
Chaque route a des tests : succès, refus de rôle, données invalides. Une tâche n'est finie que quand les tests passent
**et** que le résultat a été montré. Les contrats d'API sont dans `contracts/openapi/`. Une route absente du contrat
n'existe pas ; modifier un contrat passe par une branche séparée.

## 4. Si le jury demande « qu'est-ce que vous avez fait, vous ? » (PF)

À dire, en 1 minute :

> « Je suis responsable de l'infrastructure et de la partie vitrine. J'ai mis en place Docker Compose avec une base
> PostgreSQL par service, le squelette commun des services, la Gateway Nginx avec l'authentification centralisée,
> puis les services medias, contenu et finances, et les pages d'administration correspondantes, dont le tableau de bord.
> Enfin j'ai mis en place la CI GitHub Actions, le HTTPS avec Caddy, les sauvegardes PostgreSQL et le déploiement.
> Chaque tâche est testée et vérifiée de bout en bout. »

À savoir répondre :

| Question | Réponse |
|---|---|
| Pourquoi une base par service ? | Isolation : un service ne peut pas abîmer les données d'un autre, chacun se déploie seul. |
| Pourquoi des événements et pas des appels directs ? | Finances n'a pas besoin que commandes soit en marche : l'événement attend dans Redis. |
| C'est quoi l'outbox ? | L'événement est écrit avec la donnée dans la même transaction, puis publié : on ne le perd pas si le service plante. |
| Et si un événement arrive deux fois ? | L'inbox (`evenements_traites`) l'ignore : traitement idempotent. |
| Pourquoi `auth_request` ? | L'authentification est faite à un seul endroit (Gateway + identite) ; les services reçoivent seulement `X-User-*`. |
| Différence 401 / 403 ? | 401 : pas connecté. 403 : connecté mais pas le droit (rôle). |
| Comment sais-tu que le tableau de bord est juste ? | Je l'ai comparé à des requêtes SQL directes sur les bases : mêmes chiffres. |
| Que se passe-t-il si un service est en panne ? | Le tableau de bord renvoie 503 avec un message clair au bout de 3 s, jamais des chiffres faux. |
| À quoi sert la CI ? | Elle lance tous les tests et démarre toute la pile à chaque PR : on voit une régression avant la fusion. |
| Pourquoi HTTPS avec Caddy ? | Certificats Let's Encrypt automatiques et renouvelés ; seuls 80 et 443 sont exposés. |
| Comment tu sais que les sauvegardes marchent ? | Chaque dump est relu avec `pg_restore -l`, et j'ai fait un essai de restauration. |
| Qu'est-ce qui n'est pas fait / limites ? | Pas de test sur un vrai domaine (certificat Let's Encrypt), pas de supervision ni d'alertes, une seule machine. |
