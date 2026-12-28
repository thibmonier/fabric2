#!/usr/bin/env bash
# Tests du script Tools/verifier-avant-push.sh sur un dépôt Git jetable (TASK-028).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/verifier-avant-push.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0

nouveau_depot() {
    local d="$TMP/$1"
    mkdir -p "$d/tests"
    git -C "$d" init -q
    printf '<phpunit><php><server name="KERNEL_CLASS" value="App\\Kernel" /></php></phpunit>\n' > "$d/phpunit.dist.xml"
    echo 'requis' > "$d/tests/bootstrap.php"
    echo 'APP_ENV=dev' > "$d/.env.dist"
    echo 'APP_ENV=test' > "$d/.env.test"
    printf '.env.test\n' > "$d/.gitignore"
    git -C "$d" add .gitignore phpunit.dist.xml tests/bootstrap.php .env.dist
    git -C "$d" -c user.name=t -c user.email=t@t commit -q -m init
    echo "$d"
}

lancer() { # $1 dépôt, $2 commande de tests
    VERIFIER_RACINE="$1" VERIFIER_COMMANDE_TESTS="$2" VERIFIER_FICHIERS_REQUIS="phpunit.dist.xml tests/bootstrap.php .env.dist" \
        bash "$SCRIPT" > "$TMP/sortie" 2>&1
}

attendre() { # $1 nom, $2 code attendu (0 ou échec), $3 code réel
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then
        echo "ok   $1"
    else
        echo "ECHEC $1 (code $3)"
        cat "$TMP/sortie"
        echec=1
    fi
}

d="$(nouveau_depot nominal)"
lancer "$d" 'test ! -e .env.test' && c=0 || c=$?
attendre "passe quand tout est en place et que les tests n'ont pas besoin de .env.test" ok "$c"
[ -f "$d/.env.test" ] || { echo "ECHEC .env.test non restauré"; echec=1; }

d="$(nouveau_depot besoin-env-test)"
lancer "$d" 'test -e .env.test' && c=0 || c=$?
attendre "échoue quand les tests exigent .env.test" ko "$c"
[ -f "$d/.env.test" ] || { echo "ECHEC .env.test non restauré après échec"; echec=1; }

d="$(nouveau_depot sans-kernel)"
echo '<phpunit/>' > "$d/phpunit.dist.xml"
lancer "$d" true && c=0 || c=$?
attendre "échoue quand KERNEL_CLASS n'est pas déclaré" ko "$c"

d="$(nouveau_depot fichier-ignore)"
echo 'tests/bootstrap.php' >> "$d/.gitignore"
git -C "$d" rm -q --cached tests/bootstrap.php
lancer "$d" true && c=0 || c=$?
attendre "échoue quand un fichier requis est ignoré par Git" ko "$c"

d="$(nouveau_depot fichier-manquant)"
git -C "$d" rm -q -f .env.dist
lancer "$d" true && c=0 || c=$?
attendre "échoue quand un fichier requis n'est pas versionné" ko "$c"

exit "$echec"
