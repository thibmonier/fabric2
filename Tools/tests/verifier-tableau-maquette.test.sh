#!/usr/bin/env bash
# Tests de Tools/verifier-tableau-maquette.php : tableau « Comparaison à la maquette » d'une fiche d'écran (TASK-481).
set -euo pipefail

SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/verifier-tableau-maquette.php"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echec=0
verdict() { # $1 libellé, $2 ok|ko, $3 code
    if { [ "$2" = ok ] && [ "$3" -eq 0 ]; } || { [ "$2" = ko ] && [ "$3" -ne 0 ]; }; then echo "ok   $1"
    else echo "ECHEC $1 (code $3)"; cat "$TMP/sortie"; echec=1; fi
}
fiche() { # $1 nom, stdin = contenu
    { printf '# US-900: Écran\n\n## Écarts admis avec la maquette\n\n- aucun\n\n'; cat; } > "$TMP/$1.md"
}
lancer() { php "$SCRIPT" "$@" > "$TMP/sortie" 2>&1; }
ENTETE='## Comparaison à la maquette

| Élément de la maquette | Livré | Écart admis et raison |
|---|---|---|'

printf '%s\n| Tuiles de santé | Oui, 3 tuiles | Aucun |\n| Écran « Staffing par profil » | Non livré | Reporté au sprint 10, décision du PO |\n\n## Suite\n' "$ENTETE" | fiche valide
lancer "$TMP/valide.md" && c=0 || c=$?; verdict "tableau complet, écran non livré listé : accepté" ok "$c"

printf '## Critères\n\nrien\n' | fiche sans
lancer "$TMP/sans.md" && c=0 || c=$?; verdict "fiche sans tableau : refusée" ko "$c"
grep -q 'Comparaison à la maquette' "$TMP/sortie" && grep -q 'sans.md' "$TMP/sortie"; verdict "refus : fiche et section nommées" ok $?

printf '%s\n' "$ENTETE" | fiche vide
lancer "$TMP/vide.md" && c=0 || c=$?; verdict "tableau sans aucune ligne : refusé" ko "$c"

printf '%s\n| Tuiles | Oui |  |\n' "$ENTETE" | fiche cellule-vide
lancer "$TMP/cellule-vide.md" && c=0 || c=$?; verdict "ligne avec une cellule vide : refusée" ko "$c"
grep -q 'ligne' "$TMP/sortie"; verdict "refus : ligne signalée" ok $?

printf '%s\n| Tuiles | … | Aucun |\n' "$ENTETE" | fiche modele
lancer "$TMP/modele.md" && c=0 || c=$?; verdict "ligne laissée au modèle (…) : refusée" ko "$c"

printf '## Comparaison à la maquette\n\n| Élément | Autre |\n|---|---|\n| a | b |\n' | fiche mauvais-entete
lancer "$TMP/mauvais-entete.md" && c=0 || c=$?; verdict "colonnes attendues absentes : refusé" ko "$c"

lancer "$TMP/valide.md" "$TMP/sans.md" && c=0 || c=$?; verdict "plusieurs fiches : une seule invalide suffit à refuser" ko "$c"
lancer && c=0 || c=$?; verdict "sans argument : usage" ko "$c"
lancer "$TMP/absente.md" && c=0 || c=$?; verdict "fiche introuvable : refusée" ko "$c"

exit "$echec"
