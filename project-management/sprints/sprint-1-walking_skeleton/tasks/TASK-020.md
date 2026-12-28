# TASK-020: Documentation du format commun et jeu fictif CSV

## Métadonnées
- **ID**: TASK-020
- **US**: US-002
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-015
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`docs/format-commun.md` avec un exemple par type (clients, projets, lots, collaborateurs, temps). Jeu fictif : 12 projets dont 3 pour Camille, sans donnée réelle.

## Fichiers à créer ou modifier

- `docs/format-commun.md`
- `fixtures/csv/`

## Critères de validation

- [ ] le jeu fictif s'importe sans anomalie

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
