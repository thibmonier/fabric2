#!/usr/bin/env bash
# Reproduit les conditions de la CI avant un push (TASK-028, TASK-128) :
#  1. KERNEL_CLASS est déclaré dans phpunit.dist.xml (la CI n'a pas de .env.test) ;
#  2. les fichiers requis par les tests sont versionnés et non ignorés par Git ;
#  3. les assets sont prêts (importmap:install puis asset-map:compile), comme dans la CI et le Dockerfile ;
#  4. la base de test est migrée, puis la suite complète passe (composer quality) ;
#  5. migrations sans doublon ni version hors plage de la lane, et `php -l` sur les fichiers PHP de la branche (TASK-196) ;
#  6. composer.json, le conteneur et le YAML de config/ sont valides, avec les mêmes commandes que la CI ;
#  7. le YAML de statut du sprint, s'il existe, reste valide après une écriture scriptée.
# Le script s'exécute sur l'hôte (il lance Docker). Commandes remplaçables pour les tests :
# VERIFIER_RACINE, VERIFIER_FICHIERS_REQUIS, VERIFIER_COMMANDE_{IMPORTMAP,ASSETS,MIGRATIONS,CTRLMIGRATIONS,SYNTAXE,VALIDATION,TESTS,STATUT}.
# VERIFIER_BASE (origin/main par défaut) : référence de la fusion ; VERIFIER_PLAGE_MIGRATIONS : préfixe de version de la lane (ex. 2026123001), facultatif.
set -euo pipefail

racine="${VERIFIER_RACINE:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
fichiers_requis="${VERIFIER_FICHIERS_REQUIS:-phpunit.dist.xml behat.dist.php tests/bootstrap.php .env.dist fixtures/csv}"
web="docker compose run --rm web"
sans_db="docker compose run --rm --no-deps web"
commande_importmap="${VERIFIER_COMMANDE_IMPORTMAP:-$sans_db php bin/console importmap:install}"
commande_assets="${VERIFIER_COMMANDE_ASSETS:-$sans_db php bin/console asset-map:compile}"
commande_migrations="${VERIFIER_COMMANDE_MIGRATIONS:-docker compose up -d --wait db && $web php bin/console doctrine:database:create --env=test --if-not-exists && $web php bin/console doctrine:migrations:migrate --env=test --no-interaction}"
base="${VERIFIER_BASE:-origin/main}"
plage="${VERIFIER_PLAGE_MIGRATIONS:-}"
option_plage="${plage:+--plage=$plage}"
# Les listes de fichiers sont établies sur l'hôte : dans un worktree, le .git n'est pas monté dans le conteneur.
commande_ctrlmigrations="${VERIFIER_COMMANDE_CTRLMIGRATIONS:-$sans_db php Tools/verifier-migrations.php migrations $option_plage \$(git diff --name-only --diff-filter=A $base...HEAD -- migrations)}"
commande_syntaxe="${VERIFIER_COMMANDE_SYNTAXE:-fichiers=\$(git diff --name-only --diff-filter=ACMR $base...HEAD -- '*.php'); if [ -n \"\$fichiers\" ]; then $sans_db bash Tools/verifier-syntaxe-php.sh \$fichiers; fi}"
commande_validation="${VERIFIER_COMMANDE_VALIDATION:-$sans_db composer validate --strict && $sans_db php bin/console lint:container && $sans_db php bin/console lint:yaml config --parse-tags}"
commande_tests="${VERIFIER_COMMANDE_TESTS:-$web composer quality}"
commande_statut="${VERIFIER_COMMANDE_STATUT:-if [ -f .bmad/sprint-status.yaml ]; then $sans_db php bin/console lint:yaml .bmad/sprint-status.yaml; fi}"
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

etape() { # $1 libellé, $2 commande
    echo "== $1"
    bash -c "$2" || { echo "ECHEC : $1." >&2; exit 1; }
}

etape "importmap:install" "$commande_importmap"
etape "asset-map:compile" "$commande_assets"
etape "base de test" "$commande_migrations"
etape "migrations (doublons, plage de la lane)" "$commande_ctrlmigrations"
etape "php -l sur les fichiers PHP de la branche" "$commande_syntaxe"
etape "composer.json, conteneur et YAML de config (comme la CI)" "$commande_validation"
etape "suite de tests (comme la CI)" "$commande_tests"
etape "YAML de statut" "$commande_statut"
echo "OK : prêt à pousser."
