#!/usr/bin/env bash
# Tests de Tools/preparer-bases-test.sh : la console est remplacée par un enregistreur (TASK-198).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/preparer-bases-test.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0
printf '#!/usr/bin/env bash\necho "TEST_TOKEN=${TEST_TOKEN:-} $*" >> "%s/appels"\n' "$TMP" > "$TMP/console"
chmod +x "$TMP/console"

verdict() {
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie" 2>/dev/null; echec=1; fi
}

CONSOLE="$TMP/console" bash "$SCRIPT" 3 > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "prépare une base par processus" ok "$c"
for jeton in 1 2 3; do
    grep -q "^TEST_TOKEN=$jeton doctrine:database:create --env=test --if-not-exists" "$TMP/appels" || { echo "ECHEC création absente pour le jeton $jeton"; echec=1; }
    grep -q "^TEST_TOKEN=$jeton doctrine:migrations:migrate --env=test --no-interaction" "$TMP/appels" || { echo "ECHEC migration absente pour le jeton $jeton"; echec=1; }
done
[ "$(wc -l < "$TMP/appels")" -eq 6 ] || { echo "ECHEC nombre d'appels inattendu"; echec=1; }

CONSOLE="$TMP/console" bash "$SCRIPT" 0 > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "refuse zéro processus" ko "$c"
CONSOLE="$TMP/console" bash "$SCRIPT" abc > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "refuse un nombre non numérique" ko "$c"

printf '#!/usr/bin/env bash\nexit 3\n' > "$TMP/console-ko"; chmod +x "$TMP/console-ko"
CONSOLE="$TMP/console-ko" bash "$SCRIPT" 2 > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "échoue si une préparation échoue" ko "$c"

exit "$echec"
