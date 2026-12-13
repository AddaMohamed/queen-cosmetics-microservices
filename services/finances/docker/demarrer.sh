#!/bin/sh
# Démarrage d'un service : migrations, puis consommateur (inbox) et API. finances ne publie aucun événement.
set -e

php artisan migrate --force

# La boucle redémarre si la commande s'arrête (erreur Redis, base indisponible...).
(while true; do php artisan evenements:consommer || true; sleep 2; done) &

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}" --no-reload
