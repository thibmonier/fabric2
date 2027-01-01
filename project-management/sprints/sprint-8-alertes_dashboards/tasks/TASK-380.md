# TASK-380: Pré-clôture à mi-sprint : audits, mises à jour, optimisations, écarts aux maquettes

## Métadonnées
- **ID**: TASK-380
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-412, TASK-386, TASK-404, TASK-440, TASK-379
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

À mi-sprint sur ce qui est fusionné (US-051, US-052, US-056, US-054, début d'US-057) : audit UX/UI et accessibilité (axe-core dans les deux thèmes), audit technique (architecture, requêtes, tailles de classes), audit de sécurité (droits et masquage sur chaque nouvel endpoint, contrôle périodique, journaux sans secret), mises à jour (`composer outdated`, `composer audit`, `importmap:audit`, images Docker et Playwright), optimisations (CI plus rapide, image Alpine : décision consignée), écarts aux maquettes des écrans livrés. Un audit par périmètre, rapport partiel au premier tiers (action 3). Exigence du PO avant toute clôture.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-8-alertes_dashboards/pre-cloture-mi-sprint.md`
- `changelog.d/pre-cloture.md`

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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
