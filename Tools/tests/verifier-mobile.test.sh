#!/usr/bin/env bash
# Tests de Tools/verifier-mobile.sh (docker compose remplacé par un enregistreur) et de la comparaison maquette (TASK-310).
set -euo pipefail

TOOLS="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SCRIPT="$TOOLS/verifier-mobile.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0
printf '#!/usr/bin/env bash\necho "$@" >> "%s/appels"\n' "$TMP" > "$TMP/compose"
chmod +x "$TMP/compose"

verdict() {
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie" 2>/dev/null; echec=1; fi
}
verifier() { if [ "$2" -eq 0 ]; then echo "ok   $1"; else echo "ECHEC $1"; cat "$TMP/appels" 2>/dev/null; echec=1; fi; }
lancer() { : > "$TMP/appels"; MOBILE_COMPOSE="$TMP/compose" MOBILE_CAPTURES="$TMP/captures" bash "$SCRIPT" "$@" > "$TMP/sortie" 2>&1; }

lancer && c=0 || c=$?
verdict "lance le service mobile sans option" ok "$c"
grep -q -- '--profile mobile run --rm --no-deps' "$TMP/appels"; verifier "service mobile à la demande" $?
grep -q -- 'design/maquettes' "$TMP/appels" && c=1 || c=0; verifier "sans --maquette : dossier des maquettes non monté" $c

lancer --maquette && c=0 || c=$?
verdict "--maquette : lance la comparaison" ok "$c"
grep -q -- "-v $TOOLS/../design/maquettes:/maquettes:ro" "$TMP/appels" || grep -qE -- '-v [^ ]*/design/maquettes:/maquettes:ro' "$TMP/appels"; verifier "--maquette : maquettes montées en lecture seule" $?
grep -q -- '--maquette' "$TMP/appels"; verifier "--maquette : option transmise au script Node" $?

lancer --maquette '--ecran=Dominique:/staffing=dashboard-staffing' && c=0 || c=$?
verdict "--ecran accepté avec --maquette" ok "$c"
grep -q -- '--ecran=Dominique:/staffing=dashboard-staffing' "$TMP/appels"; verifier "--ecran transmis tel quel" $?

lancer --maquette --lane=lane-a && c=0 || c=$?
verdict "--lane accepté avec --maquette" ok "$c"
grep -q -- '--lane=lane-a' "$TMP/appels" && grep -qE -- '--tete=[0-9a-f]{40}( |$)' "$TMP/appels"; verifier "--lane : transmis avec la tête (sha) de la lane" $?

lancer --lane=lane-a && c=0 || c=$?
verdict "--lane sans --maquette est refusé" ko "$c"

lancer --ecran=Dominique:/x=y && c=0 || c=$?
verdict "--ecran sans --maquette est refusé" ko "$c"

node "$TOOLS/tests/comparaison-maquette.test.mjs" || echec=1

exit "$echec"
