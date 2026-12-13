#!/bin/sh
# Démarrage d'un service : migrations, puis publieur (outbox), consommateur (inbox), expiration des réservations et API.
set -e

php artisan migrate --force

# Les deux boucles redémarrent si la commande s'arrête (erreur Redis, base indisponible...).
(while true; do php artisan evenements:publier || true; sleep 2; done) &
(while true; do php artisan evenements:consommer || true; sleep 2; done) &
# Réservations de stock non confirmées : expirent après 10 min (vérifié toutes les 30 s)
(while true; do php artisan stock:liberer-expirees || true; sleep 30; done) &

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}" --no-reload
