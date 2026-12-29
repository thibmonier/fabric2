#!/usr/bin/env bash
# Prépare une base de test par processus parallèle : app_test1 … app_testN (TEST_TOKEN, cf. doctrine.yaml).
# Usage : Tools/preparer-bases-test.sh <nombre-de-processus>
# À lancer dans le conteneur ; CONSOLE remplace la console Symfony (tests).
set -euo pipefail

processus="${1:-}"
if ! [[ "$processus" =~ ^[1-9][0-9]*$ ]]; then
    echo "Usage : $0 <nombre-de-processus>" >&2
    exit 2
fi

console="${CONSOLE:-php bin/console}"
pids=()
for jeton in $(seq 1 "$processus"); do
    (
        export TEST_TOKEN="$jeton"
        $console doctrine:database:create --env=test --if-not-exists
        $console doctrine:migrations:migrate --env=test --no-interaction
    ) > /dev/null &
    pids+=("$!")
done

echec=0
for pid in "${pids[@]}"; do
    wait "$pid" || echec=1
done
[ "$echec" -eq 0 ] || echo "Préparation d'une base de test en échec." >&2
exit "$echec"
