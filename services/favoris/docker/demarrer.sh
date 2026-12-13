#!/bin/sh
# Démarrage du conteneur favoris : migrations, événements, puis serveur.
set -e

php artisan migrate --force

(while true; do php artisan events:publish || true; sleep 2; done) &
(while true; do php artisan events:consume || true; sleep 2; done) &

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}" --no-reload
