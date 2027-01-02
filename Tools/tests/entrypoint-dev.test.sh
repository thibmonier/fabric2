#!/usr/bin/env bash
# Tests de docker/entrypoint-dev.sh : migrations appliquées avant le serveur de dev, jamais avant une autre commande (TASK-480).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)/docker/entrypoint-dev.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0
printf '#!/usr/bin/env bash\necho "console $*" >> "%s/appels"\n' "$TMP" > "$TMP/console"
printf '#!/usr/bin/env bash\necho "console $*" >> "%s/appels"\nexit 1\n' "$TMP" > "$TMP/console-ko"
printf '#!/usr/bin/env bash\necho "serveur $*" >> "%s/appels"\n' "$TMP" > "$TMP/frankenphp"
chmod +x "$TMP/console" "$TMP/console-ko" "$TMP/frankenphp"

verdict() { # $1 libellé, $2 ok|ko, $3 code
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie"; echec=1; fi
}
verifier() { if [ "$2" -eq 0 ]; then echo "ok   $1"; else echo "ECHEC $1"; cat "$TMP/sortie" "$TMP/appels" 2>/dev/null; echec=1; fi; }
lancer() { rm -f "$TMP/appels"; PATH="$TMP:$PATH" bash "$SCRIPT" "$@" > "$TMP/sortie" 2>&1; }

CONSOLE="$TMP/console" lancer frankenphp run && c=0 || c=$?
verdict "démarre le serveur" ok "$c"
grep -q '^console doctrine:migrations:migrate --no-interaction --allow-no-migration$' "$TMP/appels"; verifier "applique les migrations au démarrage du serveur" $?
[ "$(sed -n 1p "$TMP/appels")" != "serveur run" ]; verifier "les migrations passent avant le serveur" $?
grep -q '^serveur run$' "$TMP/appels"; verifier "le serveur reçoit ses arguments" $?

CONSOLE="$TMP/console-ko" lancer frankenphp run && c=0 || c=$?
verdict "migration en échec : arrêt" ko "$c"
grep -q 'migration' "$TMP/sortie" && ! grep -q '^serveur' "$TMP/appels"; verifier "échec : message clair, serveur non lancé" $?

MIGRATIONS_AUTO=0 CONSOLE="$TMP/console" lancer frankenphp run && c=0 || c=$?
verdict "MIGRATIONS_AUTO=0 : démarre" ok "$c"
! grep -q '^console' "$TMP/appels"; verifier "MIGRATIONS_AUTO=0 : aucune migration" $?

CONSOLE="$TMP/console" lancer frankenphp version && c=0 || c=$?
verdict "autre commande frankenphp" ok "$c"
! grep -q '^console' "$TMP/appels"; verifier "autre commande : aucune migration" $?

APP_ENV=demo CONSOLE="$TMP/console" lancer frankenphp run && c=0 || c=$?
verdict "APP_ENV=demo : refus de migrer automatiquement" ok "$c"
! grep -q '^console' "$TMP/appels"; verifier "demo et prod : jamais de migration automatique" $?

exit "$echec"
