#!/usr/bin/env bash
# Tests de Tools/fusionner-lane.sh sur des dépôts Git jetables (TASK-309).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/fusionner-lane.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0
git() { command git -c user.name=t -c user.email=t@t "$@"; }

verdict() { # $1 libellé, $2 ok|ko, $3 code
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie"; echec=1; fi
}
verifier() { if [ "$2" -eq 0 ]; then echo "ok   $1"; else echo "ECHEC $1"; cat "$TMP/sortie"; echec=1; fi; }

# Dépôt avec la branche « sprint » et une branche « lane/a » qui ajoute a.txt ; « lane/conflit » modifie f.txt comme sprint.
nouveau() {
    d="$TMP/$1"; rm -rf "$d"; mkdir -p "$d"
    git -C "$d" init -q -b sprint
    echo base > "$d/f.txt"; git -C "$d" add f.txt; git -C "$d" commit -q -m init
    git -C "$d" checkout -q -b lane/a; echo a > "$d/a.txt"; git -C "$d" add a.txt; git -C "$d" commit -q -m "lane a"
    git -C "$d" checkout -q -b lane/conflit sprint; echo lane > "$d/f.txt"; git -C "$d" commit -q -am "lane conflit"
    git -C "$d" checkout -q sprint; echo sprint > "$d/f.txt"; git -C "$d" commit -q -am "sprint"
    export FUSION_RACINE="$d" FUSION_JOURNAL="$d/var/fusions.log"
    export FUSION_COMMANDE_VERIFIER="echo verifie >> $d/verifs; $2"
}
lancer() { bash "$SCRIPT" "$@" > "$TMP/sortie" 2>&1; }

nouveau ok true
lancer lane/a && c=0 || c=$?
verdict "fusionne et vérifie" ok "$c"
[ -f "$d/a.txt" ] && [ "$(wc -l < "$d/verifs")" -eq 1 ]; verifier "la vérification tourne une fois, après la fusion" $?
grep -q ' lane/a .*OK' "$d/var/fusions.log"; verifier "journal daté : fusion OK" $?
grep -qE '^[0-9]{4}-[0-9]{2}-[0-9]{2}T' "$d/var/fusions.log"; verifier "journal : horodatage ISO" $?

nouveau echec false
head=$(git -C "$d" rev-parse HEAD)
lancer lane/a && c=0 || c=$?
verdict "vérification en échec : sortie en erreur" ko "$c"
[ "$(git -C "$d" rev-parse HEAD)" != "$head" ] && [ -f "$d/a.txt" ]; verifier "échec : la fusion n'est pas défaite automatiquement" $?
grep -q 'ECHEC' "$TMP/sortie" && grep -q ' lane/a .*ECHEC' "$d/var/fusions.log"; verifier "échec : signalé et journalisé" $?

nouveau code 'exit 7'
lancer lane/a && c=0 || c=$?
[ "$c" -eq 7 ]; verifier "échec : code d'erreur de la vérification conservé" $?

nouveau defaire false
head=$(git -C "$d" rev-parse HEAD)
lancer --defaire-si-echec lane/a && c=0 || c=$?
verdict "--defaire-si-echec : sortie en erreur" ko "$c"
[ "$(git -C "$d" rev-parse HEAD)" = "$head" ] && [ ! -f "$d/a.txt" ]; verifier "--defaire-si-echec : fusion défaite sur demande" $?
grep -q 'défaite' "$d/var/fusions.log"; verifier "--defaire-si-echec : défaite journalisée" $?

nouveau conflit true
lancer lane/conflit && c=0 || c=$?
verdict "conflit : arrêt en erreur" ko "$c"
[ ! -e "$d/verifs" ]; verifier "conflit : aucune vérification lancée" $?
grep -q 'conflit' "$d/var/fusions.log"; verifier "conflit : journalisé" $?
[ -f "$d/.git/MERGE_HEAD" ]; verifier "conflit : fusion laissée en cours pour résolution" $?

nouveau sale true
echo modif > "$d/f.txt"
lancer lane/a && c=0 || c=$?
verdict "refuse un arbre de travail modifié" ko "$c"

nouveau inconnue true
lancer lane/absente && c=0 || c=$?
verdict "refuse une branche inconnue" ko "$c"
lancer && c=0 || c=$?
verdict "refuse l'absence d'argument" ko "$c"

exit "$echec"
