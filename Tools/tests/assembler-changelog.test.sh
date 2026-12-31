#!/usr/bin/env bash
# Tests de Tools/assembler-changelog.sh sur un dossier jetable (TASK-308).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/assembler-changelog.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0

verdict() { # $1 libellé, $2 ok|ko, $3 code
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie" 2>/dev/null; echec=1; fi
}
verifier() { # $1 libellé, $2 condition (code de retour de grep)
    if [ "$2" -eq 0 ]; then echo "ok   $1"; else echo "ECHEC $1"; cat "$TMP/d/CHANGELOG.md"; echec=1; fi
}

nouveau() {
    rm -rf "$TMP/d"; mkdir -p "$TMP/d/changelog.d"
    printf '# Changelog\n\nFormat : Keep a Changelog.\n\n## [Unreleased]\n\n## [0.1.0] - 2026-01-01\n\n### Added\n\n- ancien\n' > "$TMP/d/CHANGELOG.md"
    printf '# Format\n' > "$TMP/d/changelog.d/README.md"
}
lancer() { CHANGELOG_RACINE="$TMP/d" bash "$SCRIPT" "$@" > "$TMP/sortie" 2>&1; }

nouveau
printf '### Ajouté\n\n- US-043 : écran A\n\n### Corrigé\n\n- US-043 : bogue A\n' > "$TMP/d/changelog.d/US-043.md"
printf '### Modifié\n\n- US-042 : écran B\n\n### Ajouté\n\n- US-042 : écran C\n' > "$TMP/d/changelog.d/US-042.md"
lancer 0.7.0 2026-01-15 && c=0 || c=$?
verdict "assemble des catégories mélangées" ok "$c"
grep -q '^## \[0.7.0\] - 2026-01-15$' "$TMP/d/CHANGELOG.md"; verifier "ajoute la version datée" $?
[ "$(grep -n '^## \[' "$TMP/d/CHANGELOG.md" | cut -d: -f2 | paste -sd'|' -)" = '## [Unreleased]|## [0.7.0] - 2026-01-15|## [0.1.0] - 2026-01-01' ]; verifier "version placée sous Unreleased, avant l'ancienne" $?
sed -n '/^## \[0.7.0\]/,/^## \[0.1.0\]/p' "$TMP/d/CHANGELOG.md" | grep -v '^$' > "$TMP/section"
[ "$(grep '^###' "$TMP/section" | paste -sd'|' -)" = '### Added|### Changed|### Fixed' ]; verifier "catégories ordonnées et traduites (Added, Changed, Fixed)" $?
[ "$(grep '^- ' "$TMP/section" | head -2 | paste -sd'|' -)" = '- US-042 : écran C|- US-043 : écran A' ]; verifier "Added regroupe les fragments par nom de fichier" $?
[ ! -e "$TMP/d/changelog.d/US-042.md" ] && [ ! -e "$TMP/d/changelog.d/US-043.md" ]; verifier "supprime les fragments" $?
[ -f "$TMP/d/changelog.d/README.md" ]; verifier "garde le README de changelog.d" $?
grep -q -- '- ancien' "$TMP/d/CHANGELOG.md"; verifier "conserve l'historique" $?

nouveau
: > "$TMP/d/changelog.d/US-044.md"
printf '\n\n' > "$TMP/d/changelog.d/US-045.md"
cp "$TMP/d/CHANGELOG.md" "$TMP/avant"
lancer 0.7.0 2026-01-15 && c=0 || c=$?
verdict "fragments vides : rien à assembler, sortie sans erreur" ok "$c"
cmp -s "$TMP/avant" "$TMP/d/CHANGELOG.md"; verifier "fragments vides : CHANGELOG inchangé" $?
[ ! -e "$TMP/d/changelog.d/US-044.md" ]; verifier "fragments vides supprimés" $?

nouveau
lancer 0.7.0 2026-01-15 && c=0 || c=$?
verdict "aucun fragment : sans erreur" ok "$c"
cmp -s "$TMP/avant" "$TMP/d/CHANGELOG.md"; verifier "aucun fragment : CHANGELOG inchangé" $?

nouveau
printf '### Ajouté\n\n- bon\n' > "$TMP/d/changelog.d/US-046.md"
printf '### Inconnu\n\n- mauvais\n' > "$TMP/d/changelog.d/US-047.md"
cp "$TMP/d/CHANGELOG.md" "$TMP/avant"
lancer 0.7.0 2026-01-15 && c=0 || c=$?
verdict "refuse une catégorie inconnue" ko "$c"
cmp -s "$TMP/avant" "$TMP/d/CHANGELOG.md" && [ -e "$TMP/d/changelog.d/US-046.md" ]; verifier "échec : rien modifié ni supprimé" $?

nouveau
printf -- '- sans catégorie\n' > "$TMP/d/changelog.d/US-048.md"
lancer 0.7.0 2026-01-15 && c=0 || c=$?
verdict "refuse une ligne avant toute catégorie" ko "$c"

nouveau
printf '### Ajouté\n\n- x\n' > "$TMP/d/changelog.d/US-049.md"
lancer > "$TMP/sortie" 2>&1 && c=0 || c=$?
verdict "refuse l'absence de version" ko "$c"
lancer 0.7.0 pas-une-date && c=0 || c=$?
verdict "refuse une date invalide" ko "$c"

nouveau
printf '### Ajouté\n\n- x\n' > "$TMP/d/changelog.d/US-049.md"
lancer 0.1.0 2026-01-15 && c=0 || c=$?
verdict "refuse une version déjà présente" ko "$c"

exit "$echec"
