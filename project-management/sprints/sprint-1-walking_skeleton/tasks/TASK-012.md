# TASK-012: Revue US-001 et export OpenAPI

## Métadonnées
- **ID**: TASK-012
- **US**: US-001
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 0,5h
- **Temps passé**: 0h
- **Depends on**: TASK-011
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Relecture avec la checklist DoD, export du contrat OpenAPI, CHANGELOG.

## Fichiers à créer ou modifier

- `CHANGELOG.md`
- `docs/openapi.json`

## Critères de validation

- [ ] checklist DoD cochée
- [x] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
