#!/usr/bin/env bash
# Tests de Tools/creer-worktree-lane.sh sur des dépôts Git jetables (TASK-125).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/creer-worktree-lane.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0
git_t() { git -c user.name=t -c user.email=t@t "$@"; }

# $1 nom : dépôt « origin » (nu) et clone de travail, `main` + branche du sprint en avance sur main.
nouveau_depot() {
    git init -q --bare "$TMP/$1.git"
    git clone -q "$TMP/$1.git" "$TMP/$1" 2>/dev/null
    git -C "$TMP/$1" checkout -q -b main
    echo a > "$TMP/$1/a"; git -C "$TMP/$1" add a; git_t -C "$TMP/$1" commit -q -m un
    git -C "$TMP/$1" checkout -q -b feature/sprint-x
    echo b > "$TMP/$1/b"; git -C "$TMP/$1" add b; git_t -C "$TMP/$1" commit -q -m deux
    git -C "$TMP/$1" push -q origin main feature/sprint-x 2>/dev/null
    git -C "$TMP/$1" checkout -q main
}

verdict() { # $1 nom, $2 ok|ko, $3 code
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie"; echec=1; fi
}

nouveau_depot nominal
(cd "$TMP/nominal" && bash "$SCRIPT" lane-a feature/sprint-x "$TMP/lane-a" > "$TMP/sortie" 2>&1) && c=0 || c=$?
verdict "crée un worktree dont le HEAD est celui de la branche du sprint" ok "$c"
[ "$(git -C "$TMP/lane-a" rev-parse HEAD)" = "$(git -C "$TMP/nominal" rev-parse origin/feature/sprint-x)" ] || { echo "ECHEC HEAD différent de la branche du sprint"; echec=1; }
[ -f "$TMP/lane-a/b" ] || { echo "ECHEC le commit du sprint est absent du worktree"; echec=1; }

journal="$TMP/nominal/var/lanes.log"
[ -f "$journal" ] && grep -q "$(printf 'lane/lane-a\tfeature/sprint-x\t')$(git -C "$TMP/nominal" rev-parse origin/feature/sprint-x)" "$journal" \
    || { echo "ECHEC la base de la lane n'est pas enregistrée dans var/lanes.log"; [ -f "$journal" ] && cat "$journal"; echec=1; }
grep -qE '^[0-9]{4}-[0-9]{2}-[0-9]{2}T' "$journal" || { echo "ECHEC journal des lanes : horodatage ISO absent"; echec=1; }

nouveau_depot inconnue
(cd "$TMP/inconnue" && bash "$SCRIPT" lane-a feature/absente "$TMP/lane-b" > "$TMP/sortie" 2>&1) && c=0 || c=$?
verdict "refuse une branche de sprint inconnue" ko "$c"
[ ! -e "$TMP/lane-b" ] || { echo "ECHEC un worktree a été créé malgré l'échec"; echec=1; }

nouveau_depot arguments
(cd "$TMP/arguments" && bash "$SCRIPT" > "$TMP/sortie" 2>&1) && c=0 || c=$?
verdict "refuse l'absence d'arguments" ko "$c"

nouveau_depot controle
(cd "$TMP/controle" && CREER_WORKTREE_BASE=main bash "$SCRIPT" lane-c feature/sprint-x "$TMP/lane-c" > "$TMP/sortie" 2>&1) && c=0 || c=$?
verdict "refuse et supprime un worktree dont la base n'est pas la branche du sprint" ko "$c"
[ ! -e "$TMP/lane-c" ] || { echo "ECHEC le worktree fautif n'a pas été supprimé"; echec=1; }
[ ! -s "$TMP/controle/var/lanes.log" ] || { echo "ECHEC une lane refusée ne doit pas être enregistrée"; echec=1; }

exit "$echec"
