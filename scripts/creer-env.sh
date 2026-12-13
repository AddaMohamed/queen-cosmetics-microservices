#!/bin/sh
# Crée .env à partir de .env.example avec des secrets aléatoires (mots de passe, jeton de service, clés Laravel).
# Ne remplace jamais un .env existant. Usage : sh scripts/creer-env.sh
set -eu
cd "$(dirname "$0")/.."

if [ -e .env ]; then
  echo ".env existe déjà : rien n'a été modifié." >&2
  exit 0
fi

hex() { openssl rand -hex 24; }
cle() { echo "base64:$(openssl rand -base64 32)"; }

while IFS= read -r ligne || [ -n "$ligne" ]; do
  case "$ligne" in
    APP_KEY_*=)        echo "${ligne}$(cle)" ;;
    *=changer-moi)     echo "${ligne%changer-moi}$(hex)" ;;
    *)                 printf '%s\n' "$ligne" ;;
  esac
done < .env.example > .env

echo ".env créé avec des secrets aléatoires. Vérifiez APP_URL et FRONTEND_URL, puis : docker compose up -d --wait"
