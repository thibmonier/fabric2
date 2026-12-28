# TASK-004: CI GitHub Actions

## Métadonnées
- **ID**: TASK-004
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-003
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Pipeline : lint, PHP-CS-Fixer, PHPStan, Deptrac, PHPUnit et Behat sur PostgreSQL réel, `composer audit`, hadolint, build et scan d'image, export OpenAPI en artefact. Actions épinglées par SHA.

## Fichiers à créer ou modifier

- `.github/workflows/ci.yml`

## Critères de validation

- [ ] CI verte sur la branche de la tâche
- [x] actions épinglées par SHA

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
