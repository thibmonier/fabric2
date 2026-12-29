#!/usr/bin/env bash
# `php -l` sur les fichiers PHP modifiés par la branche, ou fusionnés (TASK-196) : une résolution de conflit peut laisser un fichier cassé
# que ni git ni le formatage ne signalent. Sans argument : fichiers PHP changés depuis ${VERIFIER_BASE:-origin/main}. Les fichiers supprimés sont ignorés.
# Variable : PHP_BIN (interpréteur, `php` par défaut).
set -euo pipefail

php_bin="${PHP_BIN:-php}"
if [ "$#" -gt 0 ]; then
    fichiers=("$@")
else
    fichiers=()
    while IFS= read -r f; do fichiers+=("$f"); done < <(git diff --name-only --diff-filter=ACMR "${VERIFIER_BASE:-origin/main}...HEAD" -- '*.php')
fi

erreurs=0
controles=0
for fichier in ${fichiers[@]+"${fichiers[@]}"}; do
    [ -f "$fichier" ] || continue
    controles=$((controles + 1))
    "$php_bin" -l "$fichier" > /dev/null 2>&1 || { "$php_bin" -l "$fichier" >&2 || true; echo "ECHEC : erreur de syntaxe dans $fichier" >&2; erreurs=$((erreurs + 1)); }
done

[ "$erreurs" -eq 0 ] || exit 1
echo "OK : $controles fichiers PHP sans erreur de syntaxe."
