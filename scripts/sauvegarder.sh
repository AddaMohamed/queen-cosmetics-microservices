#!/bin/sh
# Sauvegarde les bases PostgreSQL de QUEEN (une par service, sans les bases _test) et les images envoyées (volume medias).
# Usage : sh scripts/sauvegarder.sh [DOSSIER] [JOURS_A_GARDER]     (défauts : ./sauvegardes et 14)
# À lancer chaque nuit (cron) depuis le dossier du projet. En production, avec les mêmes fichiers que le démarrage :
#   COMPOSE_FILE=docker-compose.yml:docker-compose.prod.yml sh scripts/sauvegarder.sh
set -eu
cd "$(dirname "$0")/.."

DOSSIER="${1:-sauvegardes}"
JOURS="${2:-14}"
CIBLE="$DOSSIER/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$CIBLE"
# Une sauvegarde qui échoue ne laisse pas de dossier vide ni incomplet.
trap '[ "$?" -eq 0 ] || rm -rf "$CIBLE"' EXIT

bases="$(docker compose exec -T postgres sh -c "psql -U \"\$POSTGRES_USER\" -d postgres -Atc \"SELECT datname FROM pg_database WHERE datname LIKE 'queen\\_%' AND datname NOT LIKE '%\\_test' ORDER BY 1\"")"
[ -n "$bases" ] || { echo "Aucune base queen_* trouvée : PostgreSQL est-il démarré ?" >&2; rmdir "$CIBLE"; exit 1; }

for base in $bases; do
  docker compose exec -T postgres sh -c "pg_dump -U \"\$POSTGRES_USER\" -Fc $base" > "$CIBLE/$base.dump"
  # Un dump vide ou tronqué ne doit jamais passer pour une sauvegarde : pg_restore -l le relit en entier.
  docker compose exec -T postgres pg_restore -l < "$CIBLE/$base.dump" > /dev/null
  echo "ok  $base ($(wc -c < "$CIBLE/$base.dump") octets)"
done

# Images envoyées (volume medias_images, monté dans le service medias).
if docker compose ps --status running --services 2>/dev/null | grep -qx medias; then
  docker compose exec -T medias tar -C /app/storage/app/images -cz . > "$CIBLE/medias-images.tar.gz"
  echo "ok  images ($(wc -c < "$CIBLE/medias-images.tar.gz") octets)"
fi

# Supprime les sauvegardes de plus de JOURS jours (seulement les dossiers datés créés par ce script).
find "$DOSSIER" -mindepth 1 -maxdepth 1 -type d -name '[0-9]*-[0-9]*' -mtime +"$JOURS" -exec rm -rf {} +

echo "Sauvegarde terminée : $CIBLE"
