# TASK-026: Tests Behat US-003 et premier test de parité écran/API

## Métadonnées
- **ID**: TASK-026
- **US**: US-003
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-024, TASK-025
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Scénarios CA-1 à CA-5 avec les profils CP et DP ; test de parité API-01 : l'écran et l'API renvoient la même liste.

## Fichiers à créer ou modifier

- `features/projet/liste.feature`
- `tests/Integration/Parite/`

## Critères de validation

- [x] 5 critères verts
- [x] parité verte

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [x] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [x] Tests associés passent
- [x] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
