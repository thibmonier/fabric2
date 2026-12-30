# TASK-307: Démonstration du sprint sur demo après merge

## Métadonnées
- **ID**: TASK-307
- **US**: - (transverse)
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-251, TASK-252, TASK-258, TASK-269, TASK-281, TASK-287, TASK-296, TASK-306
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Après la fusion de la PR et le déploiement : dérouler le sprint sur demo dans le navigateur (directeur : accueil, chiffres de la BU, décisions ; CP : fiche et sous-écrans, point hebdomadaire avec synthèse simulée ; administrateur : imports avec la source Float simulée, fraîcheur) en clair et en sombre ; consigner les écarts constatés dans `sprint-review.md` ; mettre à jour `docs/openapi.json` et le CHANGELOG. Les adaptateurs réels restent inactifs tant que le PO n'a pas posé `FLOAT_API_TOKEN` et `ANTHROPIC_API_KEY`.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-6-bu_et_p1/sprint-review.md`
- `CHANGELOG.md`
- `docs/openapi.json`

## Critères de validation

- [ ] objectif du sprint démontré sur demo
- [ ] écarts consignés avec leur traitement
- [ ] checklist DoD cochée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
