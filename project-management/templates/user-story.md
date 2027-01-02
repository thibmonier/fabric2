# US-0NN: Titre de la story

## Métadonnées
- **ID**: US-0NN
- **EPIC**: EPIC-00N
- **Sprint**: sprint-N-nom
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 0
- **Priorité (MoSCoW)**: Must
- **Persona**: P-00N
- **Créé le**: AAAA-MM-JJ
- **Mis à jour**: AAAA-MM-JJ

## Traçabilité
- **Implements**: FR-0NN
- **Dépend de**: -
- **Bloque**: -
- **Maquette de référence**: `design/maquettes/<ecran>.html` (clair et sombre) — « aucune » si la story ne touche aucun écran
- **Spec Technique**: -

## User Story

**En tant que** …,
**je veux** …,
**afin** …

## Écarts admis avec la maquette

Prose : ce qui diffère volontairement de la maquette, avec la raison (une ligne par écart). Le détail ligne à ligne va dans le tableau ci-dessous.

## Critères d'Acceptation

### CA-1 (nominal) : …
```gherkin
GIVEN …
WHEN …
THEN …
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | … |

## Notes techniques

…

## Comparaison à la maquette

**Obligatoire pour toute story qui touche `templates/`, `assets/styles/` ou `src/**/Presentation/Web`** ; à remplir AVANT la revue, pas après. Une ligne par élément de la maquette (bloc, tuile, colonne, état, thème, écran entier), **y compris les écrans et éléments de la maquette qui ne sont pas livrés** (colonne « Livré » = « Non livré », raison et report dans la dernière colonne). Aucune cellule vide.
`Tools/fusionner-lane.sh` refuse la lane si ce tableau manque dans la fiche modifiée par la lane (`Tools/verifier-tableau-maquette.php`).

| Élément de la maquette | Livré | Écart admis et raison |
|---|---|---|
| Exemple : tuiles de santé | Oui, 3 tuiles | Aucun |
| Exemple : filtre « Site » | Non livré | Donnée absente, reporté (décision du PO, AAAA-MM-JJ) |
