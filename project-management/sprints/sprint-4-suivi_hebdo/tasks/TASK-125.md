# TASK-125: Worktrees des lanes créés depuis la branche du sprint

## Métadonnées
- **ID**: TASK-125
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Script ou consigne d'orchestration : `git worktree add` avec la branche du sprint comme base, puis contrôle `git merge-base --is-ancestor <HEAD sprint> HEAD` ; refus de lancer la lane si le contrôle échoue (action 1 de la rétro du sprint 3).

## Fichiers à créer ou modifier

- `Tools/creer-worktree-lane.sh`
- `project-management/README.md`

## Critères de validation

- [ ] 100 % des worktrees du sprint 4 ont pour base le HEAD de la branche du sprint
- [ ] 0 fast-forward manuel côté worker

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
