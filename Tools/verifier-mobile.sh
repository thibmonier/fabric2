#!/usr/bin/env bash
# Vérification mobile à 375 px et 1 470 px, thèmes clair et sombre (TASK-248). Voir README, « Vérification mobile ».
# Usage : Tools/verifier-mobile.sh [--forcer-defilement]   (l'application doit tourner : docker compose up -d web)
# Captures : var/mobile/ (ignoré par git). Code de sortie 1 si un défaut est trouvé.
# Variables : MOBILE_COMPOSE (défaut « docker compose »), MOBILE_URL (défaut https://localhost:8443, via le réseau du service web),
#             MOBILE_CAPTURES (dossier hôte des captures, défaut var/mobile).
set -euo pipefail

cd "$(dirname "$0")/.."
compose=${MOBILE_COMPOSE:-docker compose}
captures=${MOBILE_CAPTURES:-var/mobile}
mkdir -p "$captures"

# shellcheck disable=SC2086
exec $compose --profile mobile run --rm --no-deps \
    -v "$(cd "$captures" && pwd):/captures" \
    mobile "${MOBILE_URL:-https://localhost:8443}" /captures "$@"
