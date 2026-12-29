# TASK-199: composer quality sous 5 minutes et process-timeout sous 600 s

## Métadonnées
- **ID**: TASK-199
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-198, TASK-196
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Enchaîner la couverture (pcov) sur la suite parallèle sans la lancer deux fois, ramener `process-timeout` de `composer.json` sous 600, et mesurer `composer quality` de bout en bout dans Docker et dans la CI.

## Fichiers à créer ou modifier

- `composer.json`
- `.github/workflows/ci.yml`
- `README.md`

## Critères de validation

- [ ] `composer quality` avec couverture < 5 min en local Docker
- [ ] `process-timeout` < 600
- [ ] durée CI relevée dans le README

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
