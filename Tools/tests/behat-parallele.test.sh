#!/usr/bin/env bash
# Tests de Tools/behat-parallele.sh : Behat est remplacé par un enregistreur (TASK-198).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/behat-parallele.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0
mkdir -p "$TMP/features/a" "$TMP/features/b"
head -c 900 /dev/zero | tr '\0' x > "$TMP/features/a/gros.feature"
head -c 500 /dev/zero | tr '\0' x > "$TMP/features/a/moyen.feature"
head -c 100 /dev/zero | tr '\0' x > "$TMP/features/b/petit.feature"
head -c 90 /dev/zero | tr '\0' x > "$TMP/features/racine.feature"
printf '#!/usr/bin/env bash\necho "TEST_TOKEN=${TEST_TOKEN:-} $*" >> "%s/appels"\n' "$TMP" > "$TMP/behat"
chmod +x "$TMP/behat"

verdict() {
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie" 2>/dev/null; echec=1; fi
}

BEHAT_CMD="$TMP/behat" bash "$SCRIPT" 2 "$TMP/features" > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "lance un processus Behat par groupe" ok "$c"
[ "$(wc -l < "$TMP/appels")" -eq 2 ] || { echo "ECHEC deux processus attendus"; echec=1; }
grep -q '^TEST_TOKEN=1 ' "$TMP/appels" || { echo "ECHEC jeton 1 absent"; echec=1; }
grep -q '^TEST_TOKEN=2 ' "$TMP/appels" || { echo "ECHEC jeton 2 absent"; echec=1; }
for f in gros moyen petit racine; do
    [ "$(grep -c "$f.feature" "$TMP/appels")" -eq 1 ] || { echo "ECHEC $f.feature doit être exécuté exactement une fois"; echec=1; }
done
# Répartition équilibrée : le plus gros fichier est seul face aux trois autres (900 contre 690).
grep -E '^TEST_TOKEN=[12] ' "$TMP/appels" | grep 'gros.feature' | grep -vq 'moyen.feature' || { echo "ECHEC répartition déséquilibrée"; echec=1; }

printf '#!/usr/bin/env bash\nexit 1\n' > "$TMP/behat-ko"; chmod +x "$TMP/behat-ko"
BEHAT_CMD="$TMP/behat-ko" bash "$SCRIPT" 2 "$TMP/features" > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "échoue si un groupe échoue" ko "$c"

BEHAT_CMD="$TMP/behat" bash "$SCRIPT" 0 "$TMP/features" > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "refuse zéro processus" ko "$c"
BEHAT_CMD="$TMP/behat" bash "$SCRIPT" 2 "$TMP/inexistant" > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "refuse un dossier sans scénarios" ko "$c"

exit "$echec"
