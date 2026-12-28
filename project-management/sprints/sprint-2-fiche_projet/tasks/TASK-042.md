# TASK-042: Tests de rejeu sur PostgreSQL réel

## Métadonnées
- **ID**: TASK-042
- **US**: US-005
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-040, TASK-041
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Tests d'intégration sur PostgreSQL réel et scénarios Behat CA-1 à CA-5.

## Fichiers à créer ou modifier

- `tests/Integration/Integration/`
- `features/integration/rejeu.feature`

## Critères de validation

- [ ] 5 critères verts, rouge d'abord

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
