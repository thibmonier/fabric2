#!/usr/bin/env bash
# Tests de Tools/lancer-apercu.sh : docker est remplacé par un enregistreur (TASK-126).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/lancer-apercu.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0
printf '#!/usr/bin/env bash\necho "$@" >> "%s/appels"\n' "$TMP" > "$TMP/docker"
chmod +x "$TMP/docker"

verdict() {
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie" 2>/dev/null; echec=1; fi
}

APERCU_DOCKER="$TMP/docker" bash "$SCRIPT" s4a 8181 > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "lance l'aperçu sur le port demandé" ok "$c"
grep -q -- '-p s4a' "$TMP/appels" || { echo "ECHEC projet compose absent"; echec=1; }
grep -q -- '--name s4a-apercu' "$TMP/appels" || { echo "ECHEC nom de conteneur absent"; echec=1; }
grep -q -- '-p 8181:8080' "$TMP/appels" || { echo "ECHEC port non publié"; echec=1; }
grep -q -- 'DEFAULT_URI=http://localhost:8181' "$TMP/appels" || { echo "ECHEC DEFAULT_URI absent"; echec=1; }
grep -q 'http://localhost:8181' "$TMP/sortie" || { echo "ECHEC URL non affichée"; echec=1; }

APERCU_DOCKER="$TMP/docker" bash "$SCRIPT" s4a abc > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "refuse un port non numérique" ko "$c"
APERCU_DOCKER="$TMP/docker" bash "$SCRIPT" 'a b' 8181 > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "refuse un nom de projet invalide" ko "$c"
APERCU_DOCKER="$TMP/docker" bash "$SCRIPT" > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "refuse l'absence d'arguments" ko "$c"

: > "$TMP/appels"
APERCU_DOCKER="$TMP/docker" bash "$SCRIPT" --arreter s4a > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "arrête l'aperçu" ok "$c"
grep -q 'rm -f s4a-apercu' "$TMP/appels" || { echo "ECHEC conteneur non supprimé"; echec=1; }

exit "$echec"
