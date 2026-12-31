# TASK-376: Démonstration du sprint sur demo après merge

## Métadonnées
- **ID**: TASK-376
- **US**: - (transverse)
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-313, TASK-314, TASK-338, TASK-344, TASK-329, TASK-333, TASK-357, TASK-366, TASK-375, TASK-324, TASK-318, TASK-308
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Après la fusion de la PR et le déploiement : dérouler le sprint sur demo (directeur : accueil avec sous-lignes, « Staffing et ressources », « Finance », fiche projet avec la marge en euros ; chef de projet : alertes en jours entiers, lien du menu, point hebdomadaire avec synthèse, déclaration d'un besoin ; administrateur : import Float sans anomalie) en clair et en sombre ; assembler le CHANGELOG (`Tools/assembler-changelog.sh`) ; consigner les écarts dans `sprint-review.md`.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-7-staffing_finance/sprint-review.md`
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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
