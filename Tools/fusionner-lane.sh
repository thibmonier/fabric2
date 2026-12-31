#!/usr/bin/env bash
# Fusionne une lane dans la branche courante (celle du sprint) puis lance la vérification complète (TASK-309).
# Usage : Tools/fusionner-lane.sh [--defaire-si-echec] <branche-de-la-lane>
# - arbre de travail propre exigé ; fusion avec commit de fusion (--no-ff) ;
# - conflit : arrêt, fusion laissée en cours pour résolution à la main (puis relancer Tools/verifier-avant-push.sh) ;
# - vérification (Tools/verifier-avant-push.sh) en échec : arrêt avec son code de sortie ; la fusion est conservée, sauf
#   avec --defaire-si-echec (git reset --hard ORIG_HEAD), jamais automatiquement ;
# - journal daté : var/fusions.log. Aucune lane suivante ne se fusionne tant que la vérification n'est pas verte.
# Variables de test : FUSION_RACINE, FUSION_JOURNAL, FUSION_COMMANDE_VERIFIER.
set -euo pipefail

defaire=0
if [ "${1:-}" = "--defaire-si-echec" ]; then defaire=1; shift; fi
[ "$#" -eq 1 ] || { echo "Usage : $0 [--defaire-si-echec] <branche-de-la-lane>" >&2; exit 2; }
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
