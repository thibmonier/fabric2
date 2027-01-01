# Fragments de changelog

Depuis le sprint 7, aucune lane ne touche `CHANGELOG.md` : chaque story écrit son propre fragment ici, ce qui supprime les conflits de fusion. Le fragment est livré dans le même commit que la story.

## Format

Un fichier par story, nommé `US-0NN.md` (ou `TASK-0NN.md` pour une tâche transverse), au format Keep a Changelog, en français :

```markdown
### Ajouté

- US-043 : écran Staffing, vue par personne et par semaine.

### Modifié

- US-043 : le menu du directeur pointe vers l'écran Staffing.

### Corrigé

- US-043 : l'intercontrat ne compte plus les congés.
```

- Catégories acceptées : `Ajouté`, `Modifié`, `Corrigé`, `Sécurité` (ou `Added`, `Changed`, `Fixed`, `Security`). N'écrire que celles qui servent.
- Sous chaque catégorie, des puces commençant par l'identifiant de la story. Une puce peut tenir sur plusieurs lignes.
- Aucun texte avant la première catégorie. Un fragment vide est toléré (supprimé sans effet).
- Ce `README.md` n'est jamais assemblé.

## Assemblage en fin de sprint

```bash
Tools/assembler-changelog.sh <version> [AAAA-MM-JJ]   # ex. Tools/assembler-changelog.sh 0.7.0 2027-01-15
```

Les fragments sont triés par nom, regroupés par catégorie (Added, Changed, Fixed, Security), insérés dans `CHANGELOG.md` sous `## [Unreleased]` dans une section `## [version] - date`, puis supprimés. Le script s'arrête sans rien modifier si un fragment est invalide ou si la version existe déjà. Test : `Tools/tests/assembler-changelog.test.sh`.
