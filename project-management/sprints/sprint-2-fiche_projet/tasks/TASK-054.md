# TASK-054: Tests de US-006 et parité

## Métadonnées
- **ID**: TASK-054
- **US**: US-006
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-052, TASK-053
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Scénarios Behat CA-1 à CA-5 et parité écran/API des indicateurs.

## Fichiers à créer ou modifier

- `features/projet/indicateurs.feature`
- `tests/Integration/Parite/`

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
