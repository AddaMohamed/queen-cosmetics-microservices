#!/bin/sh
# Tests de tous les services et du frontend, dans un projet Docker jetable (« queenci ») :
# le site en ligne et ses données ne sont pas touchés. Utilisé par Jenkins ; lançable à la main.
set -eu
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1

sh scripts/creer-env.sh
ci() { docker compose -p queenci --env-file .env --profile modele "$@"; }
trap 'ci down -v --remove-orphans >/dev/null 2>&1 || true' EXIT

ci up -d --wait postgres redis
for s in identite favoris avis catalogue packs commandes contenu finances medias modele; do
  echo "=== tests $s"
  ci run --build --rm --no-deps -e APP_KEY="base64:$(openssl rand -base64 32)" "$s" php artisan test
done

echo "=== frontend : lint et tests"
docker build -q -t queenci-frontend-tests -f - frontend <<'EOF'
FROM node:22-alpine
WORKDIR /app
COPY . .
RUN npm ci --no-audit --no-fund
EOF
docker run --rm queenci-frontend-tests sh -c 'npm run lint && npm test'
