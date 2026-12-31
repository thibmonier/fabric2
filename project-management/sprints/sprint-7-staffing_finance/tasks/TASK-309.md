# TASK-309: Vérification complète après chaque fusion de lane

## Métadonnées
- **ID**: TASK-309
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Action 2 de la rétro du sprint 6 (priorité haute) : `Tools/fusionner-lane.sh <branche>` fusionne la lane dans la branche du sprint, lance `Tools/verifier-avant-push.sh`, et s'arrête avec le code d'erreur si la vérification échoue (la fusion est défaite avec `git reset --hard ORIG_HEAD` seulement sur demande explicite, jamais automatiquement). Journal daté dans `var/fusions.log`. Le déroulé des lanes du plan l'impose avant la lane suivante.

## Fichiers à créer ou modifier

- `Tools/fusionner-lane.sh`
- `Tools/tests/fusionner-lane.test.sh`
- `Tools/verifier-avant-push.sh`
- `project-management/definition-of-done.md`

## Critères de validation

- [ ] 100 % des fusions de lane suivies d'une vérification verte avant la suivante
- [ ] échec de vérification : fusion signalée et arrêt
- [ ] mode d'emploi dans la DoD

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
