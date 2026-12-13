# Déploiement de QUEEN (HTTPS)

Un serveur Linux avec Docker (Compose v2.24 ou plus), deux noms de domaine qui pointent vers lui
(`SITE_DOMAIN` pour le site, `API_DOMAIN` pour l'API) et les ports 80 et 443 ouverts.

```sh
git clone https://github.com/AddaMohamed/queen-cosmetics-microservices.git && cd queen-cosmetics-microservices
sh scripts/creer-env.sh          # crée .env avec des secrets aléatoires
```

Dans `.env`, régler :

```
SITE_DOMAIN=queen.example.com
API_DOMAIN=api.queen.example.com
APP_URL=https://api.queen.example.com
FRONTEND_URL=https://queen.example.com
```

Démarrer :

```sh
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build --wait
sh scripts/verifier-pile.sh https://api.queen.example.com https://queen.example.com
```

Ce que fait `docker-compose.prod.yml` :

- ajoute Caddy (`deploiement/Caddyfile`) : il obtient et renouvelle seul les certificats Let's Encrypt ;
  `https://SITE_DOMAIN` va au frontend, `https://API_DOMAIN` à la Gateway ;
- ne publie plus que les ports 80 et 443 (la Gateway 8000 et le frontend 3000 restent internes) ;
- passe les services Laravel en `APP_ENV=production`.

Les certificats sont dans le volume `caddy_data` : ne pas le supprimer (Let's Encrypt limite les nouvelles demandes).
`docker compose down -v` supprime aussi les bases : en production, utiliser `down` sans `-v`.

Mise à jour : `git pull`, puis la même commande `up -d --build --wait`.
