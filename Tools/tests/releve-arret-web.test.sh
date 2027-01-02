#!/usr/bin/env bash
# Tests de Tools/releve-arret-web.sh : la commande docker est remplacée par un simulateur (TASK-482).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/releve-arret-web.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0
mkdir -p "$TMP/bin"
# « docker events » rejoue $TMP/evenements ; « docker inspect » répond avec $TMP/inspect ; les appels sont enregistrés.
cat > "$TMP/bin/docker" <<'DOCKER'
#!/usr/bin/env bash
echo "docker $*" >> "$TMP_SIM/appels"
case "$1" in
    events) cat "$TMP_SIM/evenements" ;;
    inspect) if [[ "$*" == *Config.Env* ]]; then cat "$TMP_SIM/env"; else cat "$TMP_SIM/inspect"; fi ;;
esac
DOCKER
chmod +x "$TMP/bin/docker"
export TMP_SIM="$TMP"

verdict() { # $1 libellé, $2 ok|ko, $3 code
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie" "$TMP/journal" 2>/dev/null; echec=1; fi
}
lancer() { rm -f "$TMP/journal" "$TMP/appels"; PATH="$TMP/bin:$PATH" RELEVE_JOURNAL="$TMP/journal" bash "$SCRIPT" "$@" > "$TMP/sortie" 2>&1; }

printf 'abc123 139 die\n' > "$TMP/evenements"
echo 'ExitCode=139 OOMKilled=false FinishedAt=2027-01-02T09:00:00Z Error=' > "$TMP/inspect"
echo '["APP_ENV=dev"]' > "$TMP/env"
lancer --projet s9t && c=0 || c=$?
verdict "relève un arrêt" ok "$c"
grep -q 'ExitCode=139' "$TMP/journal" && grep -q 'OOMKilled=false' "$TMP/journal" && grep -q 'FinishedAt=2027-01-02T09:00:00Z' "$TMP/journal"; verdict "journal : ExitCode, OOMKilled, FinishedAt" ok $?
grep -q 'abc123 139 die' "$TMP/journal"; verdict "journal : évènement docker brut" ok $?
grep -q 'SIGSEGV' "$TMP/journal"; verdict "code 139 signalé comme SIGSEGV" ok $?
grep -q 'ZEND_DONT_UNLOAD_MODULES=absent' "$TMP/journal"; verdict "journal : variable ZEND_DONT_UNLOAD_MODULES absente" ok $?
grep -q 'com.docker.compose.service=web' "$TMP/appels" && grep -q 'com.docker.compose.project=s9t' "$TMP/appels"; verdict "évènements filtrés sur le service web du projet" ok $?
grep -qE '^[0-9]{4}-[0-9]{2}-[0-9]{2}T' "$TMP/journal"; verdict "journal : horodatage ISO" ok $?

echo '["APP_ENV=dev","ZEND_DONT_UNLOAD_MODULES=1"]' > "$TMP/env"
lancer && c=0 || c=$?
verdict "arrêt avec l'essai ZEND_DONT_UNLOAD_MODULES" ok "$c"
grep -q 'ZEND_DONT_UNLOAD_MODULES=1' "$TMP/journal"; verdict "journal : essai ZEND_DONT_UNLOAD_MODULES=1 consigné" ok $?

printf 'a1 0 die\nb2 137 die\n' > "$TMP/evenements"
lancer && c=0 || c=$?
[ "$(wc -l < "$TMP/journal")" -eq 2 ]; verdict "un arrêt = une ligne, journal en ajout" ok $?

echo 'ExitCode=137 OOMKilled=true FinishedAt=2027-01-02T09:10:00Z Error=' > "$TMP/inspect"
printf 'c3 137 die\n' > "$TMP/evenements"
lancer && c=0 || c=$?
grep -q 'OOMKilled=true' "$TMP/journal" && ! grep -q 'SIGSEGV' "$TMP/journal"; verdict "OOM relevé sans l'étiqueter SIGSEGV" ok $?

lancer --inconnue && c=0 || c=$?
verdict "option inconnue : usage" ko "$c"

exit "$echec"
