# Fiche dyal l-oral : QUEEN Cosmetics

Mrtba mn **li ghaliban ghadi yt-sowel** l l-b3id. Ma t7fdch l-code, fhem l-fikra w 3awdha b klamk.
Kol qism fih **fin kayn** (VS Code: `Ctrl+P` → smiyt l-fichier).

---

## 1. "Présentez votre projet" (30 taniya)

> « QUEEN Cosmetics est une boutique de cosmétiques. Au départ c'était une seule application Laravel ;
> nous l'avons découpée en microservices. Une Gateway Nginx reçoit toutes les requêtes, chaque service
> a sa propre base PostgreSQL, les services communiquent par API internes ou par événements Redis,
> et le tout se lance avec Docker Compose. »

## 2. Kifach l-app khdama

```
Navigateur ──> frontend (Next.js :3000)
     │
     └──────> gateway (Nginx :8000) ──> service (Laravel) ──> base dyalo (PostgreSQL)
                    │                        │
                    └─ kat-swl identite      └─ événements ──> Redis ──> services khrin
```

| Kelma | B darija |
|---|---|
| Frontend | l-pages li kay-chof l-client |
| Backend / API | li kay-khdem men wra, kay-rje3 data (JSON) |
| Microservice | programme sghir, khdma wa7da, base dyalo |
| Monolithe | kolchi f programme wa7d |
| Gateway | l-bab l-wa7id : kat-sift kol talab l service li khasso |

**3lach microservices?** Ila service tay7 lokhrin kay-bqaw khdamin ; kol wa7d kay-t-testa w kay-t-déploya bo7do ;
kol wa7d f équipe 3ndo dossiers dyalo.
**L-3ayb (goulha ila tsowlti):** t3qid kter, réseau bin services, data m-fer9a.

## 3. Login w rôles
1. Login : identite kat-9arn l-mot de passe m3a l-hash, kat-3ti **token**.
2. Frontend kay-sift l-token m3a kol talab.
3. Gateway kat-swl identite (`auth_request`), identite kat-rje3 `X-User-Id` w `X-User-Role`.
4. Gateway kat-sifthom l service (kat-mse7 li sift l-client).
5. Service kay-choof l-rôle. **401** = ma-3rftkch, **403** = mamnou3 3lik.

4 rôles : `client`, `admin`, `responsable_produits`, `responsable_commandes`.
Fichiers : `gateway/nginx.conf`, `identite AuthController`, `catalogue UtilisateurPasserelle`.

## 4. L-services

| Service | Port | Chno kaydir | Mol-o |
|---|---|---|---|
| identite | 8001 | comptes, login, rôles, profil | A |
| favoris | 8002 | l-produits li 3jbok | A |
| avis | 8003 | notes, commentaires, réclamations | A |
| catalogue | 8004 | produits, catégories, **stock** | B |
| packs | 8005 | majmou3a dyal produits b taman wa7d | B |
| commandes | 8006 | panier, commandes, statut | B |
| contenu | 8007 | pubs, barres, thème, logo | C |
| finances | 8008 | paiements, tableau de bord | C |
| medias | 8009 | tsawr (bla base) | C |

### A
- **favoris** : `toggle` = ila l-produit f favoris kay-7ydo, ila la kay-zido. Kay-sift `favori.compte_change`.
  (`Support/Favorites.php`)
- **avis** : client kay-3ti note 1 tal 5. L-avis **ma-kay-banch** 7ta **admin yapprouvih**.
  Kay-sowel catalogue (wach produit kayn) w identite (smiyt l-client). (`ReviewController.php`)

### B
- **catalogue** : liste w détail dyal produits ; `responsable_produits` kay-zid/bedel/mse7 (corbeille + restaurer).
- **packs** : kay-jib l-produits mn catalogue (API interne).
- **commandes** (l-aktar l-i7timal) (`Support/PasserCommande.php`) :
  1. kay-jib l-client mn identite, l-produits mn catalogue ;
  2. kay-**réservi** l-stock ;
  3. kay-sajjel l-commande w l-événement ;
  4. kay-**confirmi** l-réservation ;
  5. ila wq3 mochkil → l-stock kay-rje3. Had smitha **Saga**.
  - Ma t-confirmatch f **10 dqayq** → stock kay-rje3 (`LibererReservations.php`).
  - Clicki jouj mrrat → commande **wa7da** (`Idempotency-Key`).
  - Max 5 commandes « En attente » l kol client.
  - Paiement **à la livraison**. Statuts : En attente, Acceptee, Refusee, Livree.

### C
- **contenu** : chkel dyal site ; admin kay-bedlo.
- **finances** : ma-kay-9rach base dyal commandes, kay-**sm3 événements** (`commande.livree` → Paye).
  Tableau de bord kay-sowel 3 services (`/internal/stats`) ; ila wa7d tay7 → 503.
- **medias** : kay-sajjel tsawr w kay-3rdhom.

## 5. Kifach l-services kay-hdro

| Tariqa | Imta | Mital |
|---|---|---|
| API interne `/internal/*` | khassni l-jawab **daba** | commandes → catalogue : réservi stock |
| Événement (Redis Streams) | **3lm** bli wq3at 7aja | commandes → finances : `commande.livree` |

- `/internal/*` : mamnou3a mn berra (404) w khassha `X-Service-Token`. Max **3 secondes**, sinon 503.
- **Outbox** : événement kay-tkteb f base m3a data f nafs transaction, mn be3d kay-tsift. Ma kay-dii3ch.
- **Inbox** (`evenements_traites`) : événement li wsel jouj mrrat kay-t-traita **marra wa7da**.

## 6. Kifach t-lanci l-app f PC (Windows)

1. 7ell **Docker Desktop** w tsenna 7ta y-wlli « running ».
2. F terminal f dossier dyal projet :

```powershell
docker compose up -d --build --wait
```

3. 7ell http://localhost:3000 (site) ; http://localhost:8000/health (gateway).
4. Chouf l-7ala / logs / 7bss :

```powershell
docker compose ps
```
```powershell
docker compose logs -f commandes
```
```powershell
docker compose down
```

- `.env` fih l-mots de passe (deja kayn 3ndk ; f PC jdid : `sh scripts/creer-env.sh` f Git Bash).
- ⚠️ `docker compose down -v` kay-**mse7 l-bases**.

## 7. Docker w DevOps

| Kelma | B darija | F projet |
|---|---|---|
| Image | « recette » + kolchi li khass l-programme | `services/identite/Dockerfile` |
| Conteneur | image mlli kat-khdem | wa7d l kol service |
| Docker Compose | fichier kay-lanci kolchi mra wa7da | `docker-compose.yml` |
| Volume | blasa fin l-data kat-bqa | `pgdata`, `redisdata`, `medias_images` |
| Healthcheck | « wach nta 7ay ? » | `/health` |
| depends_on | ma t-bda 7ta y-wjd postgres/redis | compose |

**Mlli service kay-bda** (`docker/demarrer.sh`) : migrations (kat-sna3 tables) → publieur → consommateur → API.

**CI** = kol push, tests kay-t-lancaw bo7dhom. **CD** = ila dazo, l-site kay-t-mis à jour.
- **GitHub Actions** (`.github/workflows/ci.yml`) : tests dyal kol service, frontend (lint + tests),
  w démarrage dyal kolchi + `scripts/verifier-pile.sh`.
- **Jenkins** (`Jenkinsfile`) : kay-chouf GitHub kol ~2 dqayq, kay-lanci `scripts/ci.sh`, ila dazo f `main` → mise en ligne.
- **HTTPS** : Caddy (`docker-compose.prod.yml`), certificat bo7do.
- **Tunnel** (`docker-compose.tunnel.yml`) : Cloudflare, lien public mn PC bla domaine.
- **Sauvegardes** : `scripts/sauvegarder.sh` / `restaurer.sh`.
- **Monitoring** (`docker-compose.outils.yml`) : cAdvisor kay-qiss conteneurs → Prometheus kay-khbbi → Grafana kay-3rd.

## 8. Tests

- **Test** = code kay-jarreb l-code w kay-goul s7i7 wla ghalat.
- Backend : **PHPUnit**, dossier `tests/Feature` f kol service, 3la base `_test` (machi base l-7aqiqiya).
- Frontend : `frontend/tests` + lint.
- Qa3ida dyal équipe : kol route → **succès, rôle mamnou3, data ghalta**.
- Ma-kayn-ch tests automatiques dyal navigateur (E2E) f `frontend/tests` : ghir fonctions.

Test dyal service wa7d :

```powershell
docker compose run --rm commandes php artisan test
```

Kolchi (Git Bash, f projet Docker jdid li kay-t-mse7 mn be3d) : `sh scripts/ci.sh`

## 9. Kifach khdemna

- 3 dyal nas : **A** (identite, favoris, avis), **B** (catalogue, packs, commandes), **C** (infra, contenu, finances, medias).
- Qbel l-code : **contrat** (chno l-routes w l-data).
- `_modele` : squelette kay-t-copia l kol service.
- Kol tâche = branche = pull request sghira, kay-9raha wa7d akhor. Ma kayn-ch push direct 3la `main`.
- Ila tsowlti 3la IA : goul l-7aqiqa (kayn `REGLES-IA.md`), w werri bli fahm.

## 10. As2ila sari3a

| So2al | Jawab |
|---|---|
| 3lach base l kol service ? | isolation : service ma-y-khsserch data dyal akhor |
| 3lach Docker ? | nafs l-environnement f ay PC, commande wa7da |
| Image vs conteneur ? | image = recette ; conteneur = li khdam |
| Ila finances tay7 ? | événements kay-tsnaw f Redis, kay-t-traitaw mlli y-rje3 |
| Ila catalogue tay7 w client bgha y-commandi ? | 503, ma kat-t-sajjel hta commande |
| Jouj clients 3la akhir produit ? | réservation : wa7d bark li kay-njah |
| Ch7al mn conteneur ? | 13 : 9 services, frontend, gateway, postgres, redis |
| Chno mazal na9es ? | alertes, une seule machine (machi haute disponibilité) |

## Plan dyal l-mraja3a
1. Qism 1, 2, 3. 2. Qism dyalk (C) : 4-C, 7, 8. 3. Qism 5 w 6. 4. A w B.
