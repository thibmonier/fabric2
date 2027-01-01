# TASK-377: Worktrees depuis la tête de la branche du sprint, fusion refusée sur base ancienne

## Métadonnées
- **ID**: TASK-377
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Action 2 de la rétro du sprint 7. `Tools/creer-worktree-lane.sh` enregistre dans `var/lanes.log` la base de chaque lane (sha de la tête de la branche du sprint à la création) ; `Tools/fusionner-lane.sh` refuse la fusion si la base de la lane n'est pas celle enregistrée ou n'est pas un ancêtre de la tête à la création, avec un message qui dit comment recréer la lane. Le refus est outrepassé seulement par un drapeau explicite journalisé. Test shell dans `Tools/tests/`. À livrer avant la première lane.

## Fichiers à créer ou modifier

- `Tools/creer-worktree-lane.sh`
- `Tools/fusionner-lane.sh`
- `Tools/tests/creer-worktree-lane.test.sh`
- `Tools/tests/fusionner-lane.test.sh`
- `project-management/definition-of-done.md`

## Critères de validation

- [ ] 0 worker recalé par fast-forward
- [ ] fusion d'une lane à base ancienne refusée (testé)
- [ ] mode d'emploi dans la DoD

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
