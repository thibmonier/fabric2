#!/usr/bin/env bash
# Tests du script Tools/verifier-avant-push.sh sur un dépôt Git jetable (TASK-028, TASK-128).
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

# Chaque étape enregistre son nom dans le journal ; $2 = étape à faire échouer (facultatif).
lancer() { # $1 dépôt, $2 étape en échec
    : > "$TMP/journal"
    local e
    for e in importmap assets migrations ctrlmigrations syntaxe validation tests statut; do
        eval "export VERIFIER_COMMANDE_$(echo $e | tr a-z A-Z)=\"\$(printf 'echo %s >> %s; ' $e $TMP/journal)\$([ \"\${2:-}\" = $e ] && echo false || echo true)\""
    done
    VERIFIER_RACINE="$1" VERIFIER_FICHIERS_REQUIS="phpunit.dist.xml tests/bootstrap.php .env.dist" \
        bash "$SCRIPT" > "$TMP/sortie" 2>&1
}

attendre() { # $1 nom, $2 ok|ko, $3 code réel
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then
        echo "ok   $1"
    else
        echo "ECHEC $1 (code $3)"
        cat "$TMP/sortie"
        echec=1
    fi
}

d="$(nouveau_depot nominal)"
lancer "$d" && c=0 || c=$?
attendre "passe quand tout est en place" ok "$c"
[ "$(paste -sd' ' "$TMP/journal")" = "importmap assets migrations ctrlmigrations syntaxe validation tests statut" ] || { echo "ECHEC ordre des étapes : $(paste -sd' ' "$TMP/journal")"; echec=1; }
[ -f "$d/.env.test" ] || { echo "ECHEC .env.test déplacé ou supprimé"; echec=1; }

d="$(nouveau_depot sans-importmap)"
lancer "$d" importmap && c=0 || c=$?
attendre "échoue quand importmap:install échoue" ko "$c"
grep -q tests "$TMP/journal" && { echo "ECHEC les tests ont été lancés sans importmap:install"; echec=1; }

d="$(nouveau_depot sans-assets)"
lancer "$d" assets && c=0 || c=$?
attendre "échoue quand asset-map:compile échoue" ko "$c"

d="$(nouveau_depot tests-en-echec)"
lancer "$d" validation && c=0 || c=$?
attendre "échoue si composer.json, le conteneur ou le YAML de config sont invalides (comme la CI)" ko "$c"

d="$(nouveau_depot validation-ok)"
lancer "$d" tests && c=0 || c=$?
attendre "échoue quand la suite échoue" ko "$c"

d="$(nouveau_depot migrations-en-double)"
lancer "$d" ctrlmigrations && c=0 || c=$?
attendre "échoue quand le contrôle des migrations échoue" ko "$c"
grep -q tests "$TMP/journal" && { echo "ECHEC les tests ont été lancés malgré des migrations en double"; echec=1; }

d="$(nouveau_depot php-casse)"
lancer "$d" syntaxe && c=0 || c=$?
attendre "échoue quand php -l échoue sur un fichier fusionné" ko "$c"
grep -q tests "$TMP/journal" && { echo "ECHEC les tests ont été lancés malgré une erreur de syntaxe"; echec=1; }

d="$(nouveau_depot statut-invalide)"
lancer "$d" statut && c=0 || c=$?
attendre "échoue quand le YAML de statut est invalide" ko "$c"

d="$(nouveau_depot sans-kernel)"
echo '<phpunit/>' > "$d/phpunit.dist.xml"
lancer "$d" && c=0 || c=$?
attendre "échoue quand KERNEL_CLASS n'est pas déclaré" ko "$c"

d="$(nouveau_depot fichier-ignore)"
echo 'tests/bootstrap.php' >> "$d/.gitignore"
git -C "$d" rm -q --cached tests/bootstrap.php
lancer "$d" && c=0 || c=$?
attendre "échoue quand un fichier requis est ignoré par Git" ko "$c"

d="$(nouveau_depot fichier-manquant)"
git -C "$d" rm -q -f .env.dist
lancer "$d" && c=0 || c=$?
attendre "échoue quand un fichier requis n'est pas versionné" ko "$c"

exit "$echec"
