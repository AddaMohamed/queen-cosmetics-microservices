#!/bin/sh
# Vérifie qu'une pile démarrée répond : Gateway, routes publiques de chaque service, routes internes fermées, frontend.
# Usage : sh scripts/verifier-pile.sh [URL_GATEWAY] [URL_FRONTEND]   (défauts : localhost:8000 et localhost:3000)
set -u
GW="${1:-http://localhost:8000}"
FRONT="${2:-http://localhost:3000}"
echec=0

code() { curl -s -o /dev/null -m 10 -w '%{http_code}' "$@"; }

attendu() {  # attendu "libellé" code_attendu code_obtenu
  if [ "$2" = "$3" ]; then echo "ok      $1 ($3)"; else echo "ECHEC   $1 : attendu $2, obtenu $3"; echec=1; fi
}

attendu "Gateway /health"                 200 "$(code "$GW/health")"
attendu "contenu : /api/theme"            200 "$(code "$GW/api/theme")"
attendu "contenu : /api/top-bars"         200 "$(code "$GW/api/top-bars")"
attendu "contenu : /api/advertisements"   200 "$(code "$GW/api/advertisements")"
attendu "catalogue : /api/products"       200 "$(code "$GW/api/products")"
attendu "catalogue : /api/categories"     200 "$(code "$GW/api/categories")"
attendu "packs : /api/packs"              200 "$(code "$GW/api/packs")"
attendu "identite : /api/auth/me sans jeton"   401 "$(code -H 'Accept: application/json' "$GW/api/auth/me")"
attendu "commandes : /api/orders sans jeton"   401 "$(code -X POST -H 'Accept: application/json' "$GW/api/orders")"
attendu "finances : /api/admin/finances sans jeton" 401 "$(code -H 'Accept: application/json' "$GW/api/admin/finances")"
attendu "finances : /api/admin/dashboard sans jeton" 401 "$(code -H 'Accept: application/json' "$GW/api/admin/dashboard")"
attendu "avis : /api/admin/reviews sans jeton" 401 "$(code -H 'Accept: application/json' "$GW/api/admin/reviews")"
attendu "routes /internal fermées à l'extérieur" 404 "$(code "$GW/internal/stats")"
attendu "frontend : /"                    200 "$(code "$FRONT/")"

exit "$echec"
