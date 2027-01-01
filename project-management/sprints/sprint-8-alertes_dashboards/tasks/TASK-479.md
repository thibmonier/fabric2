# TASK-479: Démonstration du sprint sur demo après merge

## Métadonnées
- **ID**: TASK-479
- **US**: - (transverse)
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-382, TASK-383, TASK-404, TASK-386, TASK-396, TASK-422, TASK-428, TASK-412, TASK-440, TASK-447, TASK-452, TASK-463, TASK-470, TASK-478, TASK-387
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Après la fusion de la PR et le déploiement : dérouler le sprint sur demo (chef de projet : accuser et reporter une alerte, accueil sans alerte avec échéances et dernier contrôle, risques majeurs, action échue en tête du point, confrontation staffing et reste à faire, détail des temps ; directeur : dashboard Projets, filtres sur les trois dashboards, accueil et ses liens, chiffres du 1er du mois ; administrateur : bandeau de contrôle en retard simulé, Imports, sonde Anthropic « joignable ») en clair et en sombre ; assembler le CHANGELOG (`Tools/assembler-changelog.sh`) ; consigner les écarts dans `sprint-review.md`. TASK-344 (essai réel Float) reportée tant que le jeton n'existe pas.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-8-alertes_dashboards/sprint-review.md`
- `CHANGELOG.md`
- `docs/openapi.json`

## Critères de validation

- [ ] objectif du sprint démontré sur demo
- [ ] écarts consignés avec leur traitement
- [ ] CHANGELOG assemblé

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
