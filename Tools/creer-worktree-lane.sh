#!/usr/bin/env bash
# Crée le worktree d'une lane à partir de la branche du sprint (TASK-125).
# Usage : Tools/creer-worktree-lane.sh <lane> <branche-du-sprint> [chemin] [plage-migrations]
# Refuse la lane si le HEAD du worktree ne descend pas de la branche du sprint (sinon le worker devrait faire
# un fast-forward à la main, cause d'incident au sprint 3) ; le worktree fautif est supprimé.
# Enregistre la base de la lane (sha de la tête du sprint) dans var/lanes.log (TASK-377) : Tools/fusionner-lane.sh refuse
# ensuite toute lane qui ne descend pas de cette base. Format : horodatage<TAB>branche<TAB>sprint<TAB>sha de la base.
# Variables de test : LANES_JOURNAL (journal des lanes), CREER_WORKTREE_BASE (référence utilisée à la place de la branche du sprint pour créer le worktree).
set -euo pipefail

[ "$#" -ge 2 ] || { echo "Usage : $0 <lane> <branche-du-sprint> [chemin]" >&2; exit 2; }
lane="$1"
sprint="$2"
chemin="${3:-../worktrees/${lane}}"
plage="${4:-}"

git fetch -q origin
git rev-parse --verify -q "origin/${sprint}^{commit}" > /dev/null \
    || { echo "ECHEC : origin/${sprint} est introuvable." >&2; exit 1; }

base="${CREER_WORKTREE_BASE:-origin/${sprint}}"
git worktree add -q -b "lane/${lane}" "$chemin" "$base"

if ! git -C "$chemin" merge-base --is-ancestor "origin/${sprint}" HEAD; then
    git worktree remove --force "$chemin"
    git branch -q -D "lane/${lane}"
    echo "ECHEC : le worktree ne descend pas de origin/${sprint}, lane refusée." >&2
    exit 1
fi

journal="${LANES_JOURNAL:-$(dirname "$(git rev-parse --path-format=absolute --git-common-dir)")/var/lanes.log}"
mkdir -p "$(dirname "$journal")"
printf '%s\tlane/%s\t%s\t%s\n' "$(date +%Y-%m-%dT%H:%M:%S%z)" "$lane" "$sprint" "$(git -C "$chemin" rev-parse HEAD)" >> "$journal"

echo "OK : worktree ${chemin} (branche lane/${lane}) sur $(git -C "$chemin" rev-parse --short HEAD)."
if [ -n "$plage" ]; then
    echo "Migrations de la lane : versions Version${plage}xxxx ; avant le push : VERIFIER_PLAGE_MIGRATIONS=${plage} Tools/verifier-avant-push.sh"
fi
