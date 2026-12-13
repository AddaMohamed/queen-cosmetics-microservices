#!/bin/sh
# Restaure UNE base PostgreSQL depuis un dump de scripts/sauvegarder.sh. Remplace le contenu actuel de la base.
# Usage : sh scripts/restaurer.sh queen_finances sauvegardes/20260101-030000/queen_finances.dump --oui
set -eu
cd "$(dirname "$0")/.."

if [ "$#" -ne 3 ] || [ "$3" != "--oui" ]; then
  echo "Usage : sh scripts/restaurer.sh <base> <fichier.dump> --oui" >&2
  echo "Attention : le contenu actuel de la base est remplacé. Arrêtez d'abord le service concerné." >&2
  exit 2
fi
base="$1"; fichier="$2"
case "$base" in queen_*) ;; *) echo "Base inconnue : $base" >&2; exit 2;; esac
[ -f "$fichier" ] || { echo "Fichier introuvable : $fichier" >&2; exit 2; }

docker compose exec -T postgres sh -c "pg_restore -U \"\$POSTGRES_USER\" -d $base --clean --if-exists --exit-on-error" < "$fichier"
echo "Base $base restaurée depuis $fichier."
