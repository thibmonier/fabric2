#!/usr/bin/env bash
# Exécute Behat en parallèle : les fichiers .feature sont répartis (taille décroissante, groupe le moins chargé)
# entre N processus, chacun sur sa base de test (TEST_TOKEN, cf. Tools/preparer-bases-test.sh).
# Usage : Tools/behat-parallele.sh <nombre-de-processus> [dossier-features]
# BEHAT_CMD remplace la commande Behat (tests).
set -euo pipefail

processus="${1:-}"
dossier="${2:-features}"
if ! [[ "$processus" =~ ^[1-9][0-9]*$ ]]; then
    echo "Usage : $0 <nombre-de-processus> [dossier-features]" >&2
    exit 2
fi

fichiers=()
while IFS= read -r f; do fichiers+=("$f"); done < <(find "$dossier" -name '*.feature' 2>/dev/null | sort)
if [ "${#fichiers[@]}" -eq 0 ]; then
    echo "Aucun scénario trouvé dans $dossier." >&2
    exit 2
fi

behat="${BEHAT_CMD:-php -d memory_limit=512M vendor/bin/behat --no-colors --strict --no-interaction --no-snippets}"
charge=()
groupes=()
for g in $(seq 1 "$processus"); do charge[g]=0; groupes[g]=""; done

# shortcut: taille du fichier comme proxy de la durée, à affiner (durées mesurées) si un groupe domine.
while read -r taille f; do
    cible=1
    for g in $(seq 2 "$processus"); do
        [ "${charge[g]}" -lt "${charge[cible]}" ] && cible=$g
    done
    charge[cible]=$((charge[cible] + taille))
    groupes[cible]+=" $f"
done < <(for f in "${fichiers[@]}"; do echo "$(wc -c < "$f" | tr -d ' ') $f"; done | sort -rn)

journaux="$(mktemp -d)"
trap 'rm -rf "$journaux"' EXIT
pids=()
for g in $(seq 1 "$processus"); do
    [ -n "${groupes[g]}" ] || { pids+=(0); continue; }
    # shellcheck disable=SC2086
    TEST_TOKEN="$g" $behat ${groupes[g]} > "$journaux/$g.log" 2>&1 &
    pids+=("$!")
done

echec=0
for g in $(seq 1 "$processus"); do
    pid="${pids[g-1]}"
    [ "$pid" -ne 0 ] || continue
    if wait "$pid"; then
        echo "Groupe $g : OK ($(grep -E '^[0-9]+ scenarios' "$journaux/$g.log" | sed 's/\x1b\[[0-9;]*m//g' || true))"
    else
        echec=1
        echo "Groupe $g : ÉCHEC"
        cat "$journaux/$g.log"
    fi
done
exit "$echec"
