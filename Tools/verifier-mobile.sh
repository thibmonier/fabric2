#!/usr/bin/env bash
# Vérification mobile à 375 px et 1 470 px, thèmes clair et sombre (TASK-248). Voir README, « Vérification mobile ».
# Usage : Tools/verifier-mobile.sh [--forcer-defilement]   (l'application doit tourner : docker compose up -d web)
#         Tools/verifier-mobile.sh --maquette [--ecran=<profil>:<chemin>=<maquette>]...   (TASK-310, comparaison à la maquette)
#         Tools/verifier-mobile.sh --maquette --lane=<lane> --ecran=…   (TASK-378 : rapport var/mobile/comparaison/<lane>/rapport.md, exigé par Tools/fusionner-lane.sh)
# Captures : var/mobile/ (ignoré par git) ; comparaison : var/mobile/comparaison/. Code de sortie 1 si un défaut est trouvé.
# Variables : MOBILE_COMPOSE (défaut « docker compose »), MOBILE_URL (défaut https://localhost:8443, via le réseau du service web),
#             MOBILE_CAPTURES (dossier hôte des captures, défaut var/mobile).
set -euo pipefail

cd "$(dirname "$0")/.."
compose=${MOBILE_COMPOSE:-docker compose}
captures=${MOBILE_CAPTURES:-var/mobile}
mkdir -p "$captures"

# --maquette : le dossier des maquettes est monté en lecture seule ; --ecran n'a de sens qu'avec elle.
montage_maquettes=()
maquette=0
ecran=0
lane=""
for argument in "$@"; do
    case "$argument" in
        --lane=?*) lane="${argument#--lane=}" ;;
        --maquette) maquette=1 ;;
        --ecran=*) ecran=1 ;;
    esac
done
if [ "$ecran" -eq 1 ] && [ "$maquette" -eq 0 ]; then echo "ECHEC : --ecran s'utilise avec --maquette." >&2; exit 2; fi
if [ -n "$lane" ] && [ "$maquette" -eq 0 ]; then echo "ECHEC : --lane s'utilise avec --maquette." >&2; exit 2; fi
# La tête de la lane est consignée dans le rapport : la porte de fusion refuse un rapport produit sur un autre commit.
if [ -n "$lane" ]; then set -- "$@" "--tete=$(git rev-parse HEAD)"; fi
if [ "$maquette" -eq 1 ]; then montage_maquettes=(-v "$(pwd)/design/maquettes:/maquettes:ro"); fi

# shellcheck disable=SC2086
exec $compose --profile mobile run --rm --no-deps \
    -v "$(cd "$captures" && pwd):/captures" \
    "${montage_maquettes[@]+"${montage_maquettes[@]}"}" \
    mobile "${MOBILE_URL:-https://localhost:8443}" /captures "$@"
