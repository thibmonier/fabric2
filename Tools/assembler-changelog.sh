#!/usr/bin/env bash
# Assemble les fragments de changelog.d/ dans CHANGELOG.md sous la version du sprint, puis les supprime (TASK-308).
# Usage : Tools/assembler-changelog.sh <version> [AAAA-MM-JJ]   (date du jour par défaut)
# Un fragment = changelog.d/US-0NN.md, des sections « ### Ajouté | Modifié | Corrigé | Sécurité » (ou Added, Changed, Fixed,
# Security) et des puces. Les sections sont regroupées par catégorie, fragments triés par nom. Rien n'est modifié si un
# fragment est invalide. Variable de test : CHANGELOG_RACINE (dossier contenant CHANGELOG.md et changelog.d/).
set -euo pipefail

[ "$#" -ge 1 ] || { echo "Usage : $0 <version> [AAAA-MM-JJ]" >&2; exit 2; }
version="$1"
date_version="${2:-$(date +%F)}"
racine="${CHANGELOG_RACINE:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
journal="$racine/CHANGELOG.md"

[[ "$date_version" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]] || { echo "ECHEC : date invalide « $date_version » (AAAA-MM-JJ)." >&2; exit 1; }
[ -f "$journal" ] || { echo "ECHEC : $journal introuvable." >&2; exit 1; }
if grep -qF "## [$version]" "$journal"; then echo "ECHEC : la version $version existe déjà dans CHANGELOG.md." >&2; exit 1; fi

shopt -s nullglob
fragments=()
for f in "$racine"/changelog.d/*.md; do
    [ "$(basename "$f")" = README.md ] || fragments+=("$f")
done

# Une catégorie par passe, dans l'ordre de Keep a Changelog.
corps=""
if [ "${#fragments[@]}" -gt 0 ]; then
    analyse="$(awk '
        function categorie(t) {
            if (t == "Ajouté" || t == "Added") return "Added"
            if (t == "Modifié" || t == "Changed") return "Changed"
            if (t == "Corrigé" || t == "Fixed") return "Fixed"
            if (t == "Sécurité" || t == "Security") return "Security"
            return ""
        }
        FNR == 1 { cat = "" }
        /^### / { t = substr($0, 5); sub(/[ \t]+$/, "", t); cat = categorie(t)
                  if (cat == "") { printf "ERREUR\t%s : catégorie inconnue « %s »\n", FILENAME, t; exit 1 }
                  next }
        /^[ \t]*$/ { next }
        cat == "" { printf "ERREUR\t%s : ligne avant toute catégorie « %s »\n", FILENAME, $0; exit 1 }
        { printf "%s\t%s\n", cat, $0 }
    ' "${fragments[@]}")" || { echo "ECHEC : ${analyse#ERREUR$'\t'}" >&2; exit 1; }
    for cat in Added Changed Fixed Security; do
        lignes="$(printf '%s\n' "$analyse" | awk -F'\t' -v c="$cat" '$1 == c { sub(/^[^\t]*\t/, ""); print }')"
        [ -z "$lignes" ] || corps+="### $cat"$'\n\n'"$lignes"$'\n\n'
    done
fi

if [ -n "$corps" ]; then
    section="## [$version] - $date_version"$'\n\n'"$corps"
    printf '%s' "$section" > "$journal.section"
    awk -v fichier="$journal.section" '
        !fait && /^## \[Unreleased\]/ { print; print ""; while ((getline l < fichier) > 0) print l; fait = 1; passe = 1; next }
        passe && /^[ \t]*$/ { next }
        { passe = 0; print }
    ' "$journal" > "$journal.tmp"
    rm -f "$journal.section"
    mv "$journal.tmp" "$journal"
fi
[ "${#fragments[@]}" -eq 0 ] || rm -f "${fragments[@]}"
echo "OK : ${#fragments[@]} fragment(s) assemblé(s)${corps:+ sous $version}."
