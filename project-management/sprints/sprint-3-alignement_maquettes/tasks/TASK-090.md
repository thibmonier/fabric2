# TASK-090: Tests de rendu et de contraste des composants

## Métadonnées
- **ID**: TASK-090
- **US**: US-030
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-087, TASK-088, TASK-089
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Tests de rendu des composants (Twig Component test helper) ; contraste ≥ 4,5:1 dans les deux thèmes.

## Fichiers à créer ou modifier

- `tests/Shared/Presentation/`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
