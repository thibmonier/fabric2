# TASK-029: Consigne « rouge d'abord » pour les workers

## Métadonnées
- **ID**: TASK-029
- **US**: - (transverse)
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 0,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Consigne écrite pour les workers : un commit `test(...)` dont le test échoue précède chaque `feat(...)` ; la revue de story le vérifie (action 2 de la rétro du sprint 1).

## Fichiers à créer ou modifier

- `project-management/definition-of-done.md`

## Critères de validation

- [ ] 100 % des stories du sprint 2 ont un commit de test rouge avant le code

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
