# EPIC-006: IA, fraîcheur et connecteur Float (non bloquant)

## Description (valeur métier)

Tester les questions PT-03 et PT-07 sans bloquer la décision : connecteur Float en lecture seule, synthèse IA, fraîcheur des sources.

**Exigences couvertes** : FR-030, FR-031, FR-032

## Stories associées

| ID | Titre | Points | Priorité | Dépend de |
|----|-------|--------|----------|-----------|
| US-023 | Fraîcheur des données par source | 2 | Should | US-002 |
| US-024 | Connecteur Float en lecture seule | 5 | Should | US-002, US-004 |
| US-025 | Proposition de synthèse IA du point hebdomadaire | 5 | Should | US-011 |

**Total** : 3 stories, 12 points.

## Dépendances

- **Prérequis** : EPIC-001, EPIC-003
- **Epics dépendants** : aucun

## Minimum Marketable Feature (MMF)

Aucune story de cet epic dans le MMF ; l'epic complète le prototype une fois le MMF livré.

## Estimation

- **Taille** : M
- **Sprints prévus** : sprint 5

_Le statut de l'epic est calculé depuis `.bmad/sprint-status.yaml`._
