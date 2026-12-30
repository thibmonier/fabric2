# TASK-249: Pré-clôture à mi-sprint : audits, mises à jour, écarts aux maquettes

## Métadonnées
- **ID**: TASK-249
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-248, TASK-258, TASK-261
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

À mi-sprint, sur ce qui est déjà fusionné (US-041 et le début d'US-040), au lieu de la demander en fin de sprint (action de la rétro du sprint 5) : audit UX/UI, audit technique (architecture, qualité, performance des requêtes), audit de sécurité, mises à jour de dépendances (`composer outdated`, `composer audit`), revue des écarts aux maquettes des écrans livrés. Un audit par périmètre (accueils, fiche projet, imports) avec son propre budget de tours, pour qu'aucun ne soit coupé. Les correctifs sont rangés dans la lane de leur périmètre ; ce qui ne rentre pas est consigné pour la pré-clôture finale.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-6-bu_et_p1/pre-cloture-mi-sprint.md`
- `CHANGELOG.md`

## Critères de validation

- [ ] rapport par périmètre, écarts classés (bloquant, à corriger, reporté)
- [ ] bloquants corrigés ou assignés à une lane
- [ ] mises à jour appliquées ou justifiées

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
