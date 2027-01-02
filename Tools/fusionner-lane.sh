#!/usr/bin/env bash
# Fusionne une lane dans la branche courante (celle du sprint) puis lance la vérification complète (TASK-309).
# Usage : Tools/fusionner-lane.sh [--defaire-si-echec] [--outrepasser-base=<motif>] [--sans-rapport=<motif>] [--sans-tableau=<motif>] <branche-de-la-lane>
# - arbre de travail propre exigé ; fusion avec commit de fusion (--no-ff) ;
# - conflit : arrêt, fusion laissée en cours pour résolution à la main (puis relancer Tools/verifier-avant-push.sh) ;
# - vérification (Tools/verifier-avant-push.sh) en échec : arrêt avec son code de sortie ; la fusion est conservée, sauf
#   avec --defaire-si-echec (git reset --hard ORIG_HEAD), jamais automatiquement ;
# - base (TASK-377) : refus si la lane n'est pas enregistrée dans var/lanes.log (Tools/creer-worktree-lane.sh) ou si la base
#   enregistrée n'est pas un ancêtre à la fois de la lane et de la branche du sprint ; --outrepasser-base=<motif> passe outre, journalisé ;
# - maquette (TASK-378) : une lane qui modifie templates/, assets/styles/ ou src/**/Presentation/Web exige
#   var/mobile/comparaison/<lane>/rapport.md (Tools/verifier-mobile.sh --maquette --lane=<lane>), clair et sombre, produit sur la tête
#   de la lane, sans écran « Non comparé » ; --sans-rapport=<motif> (note du PO dans la fiche) passe outre, journalisé ;
# - tableau (TASK-481) : la même lane d'écran modifie la fiche de sa story (project-management/backlog/user-stories/) avec la section
#   « Comparaison à la maquette » complète (Tools/verifier-tableau-maquette.php) ; --sans-tableau=<motif> (note du PO) passe outre, journalisé ;
# - journal daté : var/fusions.log. Aucune lane suivante ne se fusionne tant que la vérification n'est pas verte.
# Variables de test : FUSION_COMMANDE_TABLEAU, FUSION_RACINE, FUSION_JOURNAL, FUSION_COMMANDE_VERIFIER, LANES_JOURNAL, FUSION_RAPPORTS (dossier des rapports).
set -euo pipefail

defaire=0
outrepasser_base=""
sans_rapport=""
sans_tableau=""
while [ "$#" -gt 0 ]; do
    case "$1" in
        --defaire-si-echec) defaire=1 ;;
        --outrepasser-base=?*) outrepasser_base="${1#*=}" ;;
        --sans-rapport=?*) sans_rapport="${1#*=}" ;;
        --sans-tableau=?*) sans_tableau="${1#*=}" ;;
        --outrepasser-base|--sans-rapport|--sans-tableau) echo "ECHEC : $1 exige un motif (${1}=<motif>)." >&2; exit 2 ;;
        *) break ;;
    esac
    shift
done
[ "$#" -eq 1 ] || { echo "Usage : $0 [--defaire-si-echec] [--outrepasser-base=<motif>] [--sans-rapport=<motif>] [--sans-tableau=<motif>] <branche-de-la-lane>" >&2; exit 2; }
lane="$1"

racine="${FUSION_RACINE:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
cd "$racine"
journal="${FUSION_JOURNAL:-var/fusions.log}"
verifier="${FUSION_COMMANDE_VERIFIER:-Tools/verifier-avant-push.sh}"
mkdir -p "$(dirname "$journal")"

git rev-parse --verify -q "${lane}^{commit}" > /dev/null || { echo "ECHEC : branche $lane introuvable." >&2; exit 1; }
[ -z "$(git status --porcelain --untracked-files=no)" ] || { echo "ECHEC : arbre de travail modifié, commite ou range-le d'abord." >&2; exit 1; }

sprint="$(git rev-parse --abbrev-ref HEAD)"
avant="$(git rev-parse --short HEAD)"
noter() { printf '%s %s <- %s %s..%s : %s\n' "$(date +%Y-%m-%dT%H:%M:%S%z)" "$sprint" "$lane" "$avant" "$(git rev-parse --short HEAD)" "$1" >> "$journal"; }

# Garde 1 (TASK-377) : la lane descend de la base enregistrée à sa création, et cette base est dans l'historique du sprint.
controler_base() {
    local base
    base="$(awk -F'\t' -v l="$lane" '$2 == l { b = $4 } END { print b }' "$lanes" 2> /dev/null || true)"
    [ -n "$base" ] || { echo "base de la lane non enregistrée dans $lanes"; return 1; }
    git merge-base --is-ancestor "$base" "$lane" || { echo "la base enregistrée ${base:0:9} n'est pas dans l'historique de $lane"; return 1; }
    git merge-base --is-ancestor "$base" HEAD || { echo "la base enregistrée ${base:0:9} n'est pas dans l'historique de $sprint"; return 1; }
}

# Garde 2 (TASK-378) : fichiers d'écran modifiés par la lane.
touche_un_ecran() {
    git diff --name-only "$(git merge-base HEAD "$lane")" "$lane" | grep -qE '^(templates/|assets/styles/|src/.*Presentation/Web)'
}

# Le rapport vit dans le worktree de la lane (ou dans FUSION_RAPPORTS) ; repli : la racine.
trouver_rapport() {
    local nom dossier
    nom="$(echo "${lane#lane/}" | tr '/' '-')"
    dossier="$(git worktree list --porcelain | awk -v b="refs/heads/$lane" '/^worktree /{w=substr($0,10)} $0 == "branch " b {print w}')"
    for d in "${FUSION_RAPPORTS:-}" "$dossier/var/mobile/comparaison" "$racine/var/mobile/comparaison"; do
        [ -f "${d}/${nom}/rapport.md" ] && { echo "${d}/${nom}/rapport.md"; return 0; }
    done
    return 1
}

controler_rapport() {
    local rapport tete
    rapport="$(trouver_rapport)" || { echo "rapport var/mobile/comparaison/${lane#lane/}/rapport.md introuvable : lance Tools/verifier-mobile.sh --maquette --lane=${lane#lane/} --ecran=…"; return 1; }
    tete="$(git rev-parse "$lane")"
    grep -q '^# Comparaison écran / maquette' "$rapport" || { echo "$rapport n'a pas été produit par comparaison-maquette.mjs"; return 1; }
    grep -q "^Tête de la lane : $tete" "$rapport" || { echo "$rapport n'a pas été produit sur la tête actuelle de $lane (${tete:0:9}) : relance la comparaison"; return 1; }
    grep -q '(clair)' "$rapport" && grep -q '(sombre)' "$rapport" || { echo "$rapport ne couvre pas les thèmes clair et sombre"; return 1; }
    ! grep -q '^Non comparé' "$rapport" || { echo "$rapport contient des écrans non comparés"; return 1; }
}

# Garde 3 (TASK-481) : la fiche de la story d'écran, modifiée par la lane, porte le tableau « Comparaison à la maquette ».
controler_tableau() {
    local fiches fiche dossier="$racine/var/tableau-maquette"
    fiches="$(git diff --name-only --diff-filter=ACMR "$(git merge-base HEAD "$lane")" "$lane" -- 'project-management/backlog/user-stories/*.md')"
    [ -n "$fiches" ] || { echo "la lane modifie un écran sans modifier la fiche de sa story (project-management/backlog/user-stories/)"; return 1; }
    rm -rf "$dossier"; mkdir -p "$dossier"
    while IFS= read -r fiche; do git show "$lane:$fiche" > "$dossier/$(basename "$fiche")"; done <<< "$fiches"
    if [ -n "${FUSION_COMMANDE_TABLEAU:-}" ]; then
        bash -c "$FUSION_COMMANDE_TABLEAU \"$dossier\"/*.md" 2>&1
    else
        php "$(dirname "${BASH_SOURCE[0]}")/verifier-tableau-maquette.php" "$dossier"/*.md 2>&1
    fi
}

lanes="${LANES_JOURNAL:-$(dirname "$(git rev-parse --path-format=absolute --git-common-dir)")/var/lanes.log}"
refuser() { noter "REFUSEE, $1"; echo "ECHEC : $1. $2" >&2; exit 1; }
if ! motif="$(controler_base)"; then
    if [ -z "$outrepasser_base" ]; then
        refuser "$motif" "Recrée la lane depuis la tête du sprint : Tools/creer-worktree-lane.sh <lane> ${sprint} (ou --outrepasser-base=<motif>, journalisé)."
    fi
    noter "base outrepassée ($motif) : $outrepasser_base"
fi
if touche_un_ecran && ! motif="$(controler_rapport)"; then
    [ -n "$sans_rapport" ] || refuser "$motif" "Toute lane d'écran joint son rapport de comparaison à la maquette (--sans-rapport=<motif> avec la note du PO de la fiche, journalisé)."
    noter "fusion sans rapport de maquette ($motif) : $sans_rapport"
fi

if touche_un_ecran && ! motif="$(controler_tableau)"; then
    [ -n "$sans_tableau" ] || refuser "$motif" "La fiche d'écran contient le tableau « Comparaison à la maquette » (project-management/templates/user-story.md ; --sans-tableau=<motif> avec la note du PO de la fiche, journalisé)."
    noter "fusion sans tableau de maquette ($motif) : $sans_tableau"
fi

if ! git merge --no-ff --no-edit "$lane"; then
    noter "ECHEC, conflit de fusion (fusion en cours)"
    echo "ECHEC : conflit en fusionnant $lane dans $sprint. Résous-le, commite, puis lance Tools/verifier-avant-push.sh." >&2
    exit 1
fi

echo "== Vérification complète après la fusion de $lane"
code=0
bash -c "$verifier" || code=$?
if [ "$code" -eq 0 ]; then
    noter "OK, vérification verte"
    echo "OK : $lane fusionnée dans $sprint, vérification verte. La lane suivante peut être fusionnée."
    exit 0
fi

if [ "$defaire" -eq 1 ]; then
    git reset -q --hard ORIG_HEAD
    noter "ECHEC (code $code), fusion défaite sur demande (--defaire-si-echec)"
    echo "ECHEC : vérification en échec (code $code) ; fusion de $lane défaite." >&2
else
    noter "ECHEC (code $code), fusion conservée"
    echo "ECHEC : vérification en échec (code $code) après la fusion de $lane. Corrige, ou défais avec : git reset --hard ORIG_HEAD" >&2
fi
exit "$code"
