# TASK-382: Pré-clôture finale avant la PR : audits, mises à jour, optimisations, écarts aux maquettes

## Métadonnées
- **ID**: TASK-382
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-380, TASK-381, TASK-422, TASK-428, TASK-412, TASK-440, TASK-447, TASK-452, TASK-463, TASK-470, TASK-478
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Même déroulé qu'à mi-sprint sur tout le sprint, avant d'ouvrir la PR : audits UX/UI, technique, sécurité, mises à jour, optimisations (requêtes des trois dashboards et du détail des temps, `EXPLAIN` sur un jeu de 100 000 lignes), écarts aux maquettes, mise à jour du PRD (FR-040, 042, 045, 049, 050, 052, 057, 058, 059 implémentées). Les correctifs passent par une lane de correctifs. Exigence du PO avant toute clôture.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-8-alertes_dashboards/pre-cloture.md`
- `project-management/prd.md`
- `docs/openapi.json`
- `CHANGELOG.md`

## Critères de validation

- [ ] rapport signé par périmètre
- [ ] 0 écart bloquant restant
- [ ] `composer quality` vert après correctifs

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
