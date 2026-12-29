#!/usr/bin/env bash
# Lance (ou arrête) l'aperçu HTTP d'un worker sur un port donné (TASK-126), en HTTP local : aucun certificat à accepter.
# Usage : Tools/lancer-apercu.sh <projet-compose> <port>   |   Tools/lancer-apercu.sh --arreter <projet-compose>
# Charger ensuite les fixtures : docker compose -p <projet> run --rm web php bin/console doctrine:fixtures:load --no-interaction --purge-with-truncate
# Variable de test : APERCU_DOCKER (binaire docker).
set -euo pipefail

docker="${APERCU_DOCKER:-docker}"
nom_valide() { [[ "$1" =~ ^[a-z0-9][a-z0-9_-]*$ ]] || { echo "ECHEC : nom de projet invalide : $1" >&2; exit 2; }; }

if [ "${1:-}" = "--arreter" ]; then
    [ -n "${2:-}" ] || { echo "Usage : $0 --arreter <projet-compose>" >&2; exit 2; }
    nom_valide "$2"
    "$docker" rm -f "$2-apercu"
    exit 0
fi

[ "$#" -eq 2 ] || { echo "Usage : $0 <projet-compose> <port>" >&2; exit 2; }
projet="$1"
port="$2"
nom_valide "$projet"
[[ "$port" =~ ^[0-9]{4,5}$ ]] || { echo "ECHEC : port invalide : $port" >&2; exit 2; }

"$docker" compose -p "$projet" run -d --name "${projet}-apercu" -p "${port}:8080" \
    -e SERVER_NAME=:8080 -e "DEFAULT_URI=http://localhost:${port}" web
echo "Aperçu : http://localhost:${port} (arrêt : Tools/lancer-apercu.sh --arreter ${projet})"
