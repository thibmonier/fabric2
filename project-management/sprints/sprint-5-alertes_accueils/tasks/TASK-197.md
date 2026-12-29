# TASK-197: Mesurer la durée de chaque étape de composer quality

## Métadonnées
- **ID**: TASK-197
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Chronométrer cs, stan, deptrac, styles-inline, etapes-behat, phpunit, behat et test:cov dans Docker (CPU et mémoire des conteneurs notés) ; consigner la référence dans le README : sert de base aux deux tâches suivantes (action 3 de la rétro du sprint 4).

## Fichiers à créer ou modifier

- `README.md`
- `project-management/definition-of-done.md`

## Critères de validation

- [ ] tableau « étape / durée » dans le README
- [ ] étape la plus longue identifiée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
