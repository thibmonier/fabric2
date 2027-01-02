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
    for l in lane/a lane/conflit; do # base enregistrée à la création de la lane (TASK-377)
        mkdir -p "$d/var"; printf '2027-01-01T10:00:00+0000\t%s\tsprint\t%s\n' "$l" "$(git -C "$d" merge-base sprint "$l")" >> "$d/var/lanes.log"
    done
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

# TASK-377 : base enregistrée à la création de la lane.
nouveau base-inconnue true
rm "$d/var/lanes.log"
lancer lane/a && c=0 || c=$?
verdict "lane sans base enregistrée : refusée" ko "$c"
grep -q 'creer-worktree-lane' "$TMP/sortie"; verifier "lane sans base enregistrée : le message dit comment recréer la lane" $?
[ ! -e "$d/a.txt" ] && [ ! -e "$d/verifs" ]; verifier "lane sans base enregistrée : rien n'est fusionné" $?

nouveau base-differente true
sed -i.bak "s/\t[0-9a-f]\{40\}$/\t$(printf '0%.0s' $(seq 40))/" "$d/var/lanes.log"
lancer lane/a && c=0 || c=$?
verdict "base enregistrée absente de la lane : refusée" ko "$c"
grep -q 'creer-worktree-lane' "$TMP/sortie"; verifier "base différente : le message dit comment recréer la lane" $?

nouveau base-ancienne true
git -C "$d" checkout -q -b lane/vieille sprint~1; echo v > "$d/v.txt"; git -C "$d" add v.txt; git -C "$d" commit -q -m vieille
git -C "$d" checkout -q sprint
printf '2027-01-01T10:00:00+0000\tlane/vieille\tsprint\t%s\n' "$(git -C "$d" rev-parse sprint)" >> "$d/var/lanes.log"
lancer lane/vieille && c=0 || c=$?
verdict "lane dont la base enregistrée n'est pas dans son historique : refusée" ko "$c"
[ ! -e "$d/v.txt" ]; verifier "base ancienne : rien n'est fusionné" $?

lancer --outrepasser-base lane/vieille && c=0 || c=$?
verdict "--outrepasser-base sans motif : refusé" ko "$c"
lancer --outrepasser-base="reprise décidée par le PO" lane/vieille && c=0 || c=$?
verdict "--outrepasser-base=<motif> : fusion autorisée" ok "$c"
grep -q 'outrepassé.*reprise décidée par le PO' "$d/var/fusions.log"; verifier "--outrepasser-base : dérogation journalisée avec son motif" $?

# TASK-378 : porte de la comparaison à la maquette.
FICHE=project-management/backlog/user-stories/US-900-ecran.md
tableau() { printf '# US-900\n\n## Comparaison à la maquette\n\n| Élément de la maquette | Livré | Écart admis et raison |\n|---|---|---|\n| Tuiles | Oui | Aucun |\n'; }
ecran() { # $1 dépôt déjà créé ; crée lane/ecran qui touche $2 et, sauf $3=sans-fiche, sa fiche (avec le tableau sauf $3=sans-tableau)
    git -C "$d" checkout -q -b lane/ecran sprint~0; mkdir -p "$d/$(dirname "$2")"; echo x > "$d/$2"
    git -C "$d" add "$2"
    if [ "${3:-}" != sans-fiche ]; then
        mkdir -p "$d/$(dirname "$FICHE")"
        if [ "${3:-}" = sans-tableau ]; then printf '# US-900\n' > "$d/$FICHE"; else tableau > "$d/$FICHE"; fi
        git -C "$d" add "$FICHE"
    fi
    git -C "$d" commit -q -m ecran; git -C "$d" checkout -q sprint
    printf '2027-01-01T10:00:00+0000\tlane/ecran\tsprint\t%s\n' "$(git -C "$d" merge-base sprint lane/ecran)" >> "$d/var/lanes.log"
}
rapport() { # $1 contenu à écrire dans var/mobile/comparaison/ecran/rapport.md
    mkdir -p "$d/var/mobile/comparaison/ecran"; printf '%b' "$1" > "$d/var/mobile/comparaison/ecran/rapport.md"
}
complet() { printf '# Comparaison écran / maquette\n\nTête de la lane : %s\n\n## Camille · /x · m (clair)\n\nAucune différence de structure.\n\n## Camille · /x · m (sombre)\n\n- Tuiles : maquette 3, application 2 (écart -1)\n' "$(git -C "$d" rev-parse lane/ecran)"; }

for chemin in templates/a.html.twig assets/styles/a.css src/Projet/Presentation/Web/A.php; do
    nouveau "sans-rapport-$(echo "$chemin" | tr '/.' '__')" true
    ecran "$d" "$chemin"
    lancer lane/ecran && c=0 || c=$?
    verdict "lane touchant $chemin sans rapport : refusée" ko "$c"
    grep -q 'rapport.md' "$TMP/sortie" && [ ! -e "$d/$chemin" ]; verifier "sans rapport : message explicite et rien de fusionné ($chemin)" $?
done

nouveau avec-rapport true
ecran "$d" templates/a.html.twig
rapport "$(complet)"
lancer lane/ecran && c=0 || c=$?
verdict "lane d'écran avec rapport clair et sombre : fusionnée" ok "$c"

nouveau rapport-clair-seul true
ecran "$d" templates/a.html.twig
rapport "# Comparaison écran / maquette\n\nTête de la lane : $(git -C "$d" rev-parse lane/ecran)\n\n## C · /x · m (clair)\n\nAucune différence de structure.\n"
lancer lane/ecran && c=0 || c=$?
verdict "rapport sans le thème sombre : refusé" ko "$c"

nouveau rapport-perime true
ecran "$d" templates/a.html.twig
rapport "$(complet | sed 's/Tête de la lane : .*/Tête de la lane : 0000000000000000000000000000000000000000/')"
lancer lane/ecran && c=0 || c=$?
verdict "rapport produit sur une autre tête que celle de la lane : refusé" ko "$c"

nouveau rapport-non-compare true
ecran "$d" templates/a.html.twig
rapport "$(complet)\n## C · /y · m (clair)\n\nNon comparé : HTTP 500\n"
lancer lane/ecran && c=0 || c=$?
verdict "rapport avec un écran non comparé : refusé" ko "$c"

nouveau derogation true
ecran "$d" templates/a.html.twig
lancer --sans-rapport lane/ecran && c=0 || c=$?
verdict "--sans-rapport sans motif : refusé" ko "$c"
lancer --sans-rapport="note du PO du 2027-01-05 dans la fiche US-052" lane/ecran && c=0 || c=$?
verdict "--sans-rapport=<motif> : fusion autorisée" ok "$c"
grep -q 'sans rapport.*note du PO du 2027-01-05' "$d/var/fusions.log"; verifier "--sans-rapport : dérogation journalisée avec son motif" $?

# TASK-481 : porte du tableau « Comparaison à la maquette » dans la fiche de la story d'écran.
nouveau sans-tableau true
ecran "$d" templates/a.html.twig sans-tableau
rapport "$(complet)"
lancer lane/ecran && c=0 || c=$?
verdict "lane d'écran dont la fiche n'a pas le tableau : refusée" ko "$c"
grep -q 'Comparaison à la maquette' "$TMP/sortie" && [ ! -e "$d/templates/a.html.twig" ]; verifier "sans tableau : message explicite et rien de fusionné" $?

nouveau sans-fiche true
ecran "$d" templates/a.html.twig sans-fiche
rapport "$(complet)"
lancer lane/ecran && c=0 || c=$?
verdict "lane d'écran qui ne modifie aucune fiche de story : refusée" ko "$c"
grep -q 'fiche' "$TMP/sortie"; verifier "sans fiche : message explicite" $?

nouveau derogation-tableau true
ecran "$d" templates/a.html.twig sans-tableau
rapport "$(complet)"
lancer --sans-tableau lane/ecran && c=0 || c=$?
verdict "--sans-tableau sans motif : refusé" ko "$c"
lancer --sans-tableau="note du PO du 2027-01-05 dans la fiche US-900" lane/ecran && c=0 || c=$?
verdict "--sans-tableau=<motif> : fusion autorisée" ok "$c"
grep -q 'sans tableau.*note du PO du 2027-01-05' "$d/var/fusions.log"; verifier "--sans-tableau : dérogation journalisée avec son motif" $?

nouveau hors-ecran true
lancer lane/a && c=0 || c=$?
verdict "lane qui ne touche aucun écran : aucun rapport exigé" ok "$c"

exit "$echec"
