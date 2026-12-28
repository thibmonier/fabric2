#!/usr/bin/env bash
# Reproduit les conditions de la CI avant un push (TASK-028) :
#  1. KERNEL_CLASS est déclaré dans phpunit.dist.xml (la CI n'a pas de .env.test) ;
#  2. les fichiers requis par les tests sont versionnés et non ignorés par Git ;
#  3. la suite de tests passe sans .env.test (déplacé le temps du test, toujours restauré).
# Variables de test : VERIFIER_RACINE, VERIFIER_COMMANDE_TESTS, VERIFIER_FICHIERS_REQUIS.
set -euo pipefail

racine="${VERIFIER_RACINE:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
commande_tests="${VERIFIER_COMMANDE_TESTS:-docker compose run --rm web composer test}"
fichiers_requis="${VERIFIER_FICHIERS_REQUIS:-phpunit.dist.xml behat.dist.php tests/bootstrap.php .env.dist fixtures/csv}"
cd "$racine"

erreurs=0
echec() { echo "ECHEC : $1" >&2; erreurs=$((erreurs + 1)); }

if ! grep -q 'name="KERNEL_CLASS"' phpunit.dist.xml 2>/dev/null; then
    echec "KERNEL_CLASS n'est pas déclaré dans phpunit.dist.xml (la CI n'a pas de .env.test)."
fi

for fichier in $fichiers_requis; do
    if [ -z "$(git ls-files -- "$fichier")" ]; then
        echec "$fichier n'est pas versionné."
    elif git check-ignore -q -- "$fichier"; then
        echec "$fichier est ignoré par Git."
    fi
done

[ "$erreurs" -eq 0 ] || exit 1

deplace=""
restaurer() {
    if [ -n "$deplace" ] && [ -f "$deplace" ]; then
        mv "$deplace" .env.test
    fi
}
trap restaurer EXIT INT TERM

if [ -f .env.test ]; then
    deplace=".env.test.verifier-avant-push"
    mv .env.test "$deplace"
fi

echo "Tests sans .env.test (comme la CI) : $commande_tests"
# shellcheck disable=SC2086 # la commande est un texte à découper en mots
$commande_tests || { echo "ECHEC : les tests échouent sans .env.test." >&2; exit 1; }
echo "OK : prêt à pousser."
