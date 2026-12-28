# Matrice des dépendances — prototype

## Entre epics

```mermaid
graph LR
    E1[EPIC-001 Socle et import] --> E2[EPIC-002 Fiche projet]
    E1 --> E3[EPIC-003 Point hebdo et notes]
    E1 --> E5[EPIC-005 Design system]
    E2 --> E3
    E2 --> E4[EPIC-004 Accueils et alertes]
    E3 --> E4
    E5 --> E4
    E1 --> E6[EPIC-006 IA, fraîcheur, Float]
    E3 --> E6
```

| Epic | Dépend de | Bloque |
|------|-----------|--------|
| EPIC-001 | — | EPIC-002, 003, 005, 006 |
| EPIC-002 | EPIC-001 | EPIC-003, 004 |
| EPIC-003 | EPIC-001, 002 | EPIC-004, 006 |
| EPIC-004 | EPIC-002, 003, 005 | — |
| EPIC-005 | EPIC-001 (US-001) | EPIC-004 (US-019) |
| EPIC-006 | EPIC-001, 003 | — |

## Entre stories

```mermaid
graph TD
    US001 --> US002
    US001 --> US021
    US002 --> US003
    US002 --> US004
    US002 --> US005
    US002 --> US010
    US002 --> US023
    US003 --> US006
    US003 --> US009
    US003 --> US014
    US003 --> US015
    US006 --> US007
    US006 --> US008
    US006 --> US011
    US006 --> US016
    US011 --> US012
    US011 --> US013
    US011 --> US025
    US012 --> US016
    US021 --> US022
    US016 --> US017
    US001 --> US017
    US016 --> US018
    US015 --> US018
    US010 --> US019
    US022 --> US019
    US008 --> US020
    US019 --> US020
    US004 --> US024
    US002 --> US024
```

## Chemin critique

**US-001 → US-002 → US-003 → US-006 → US-011 → US-012 → US-016 → US-017** (8 stories, 49 points) : c'est la chaîne
import → atterrissage → point hebdo → alerte → accueil, qui porte aussi le MMF. Un retard sur l'une de ces stories
décale la démonstration des questions PT-04 et PT-05.

Chemin secondaire : US-010 → US-019 → US-020 (chiffres BU), qui dépend aussi de US-022 (graphiques) et US-008 (marges).

## Points d'attention

- US-012 évalue le rouge imposé directement en attendant le moteur d'alertes (US-016) ; US-016 reprend cette règle.
- US-024 (Float) et US-025 (IA) sont non bloquantes : elles peuvent sortir du sprint 5 sans affecter la décision.
