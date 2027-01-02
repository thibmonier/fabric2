# TASK-483: Pré-clôture à mi-sprint : audits, mises à jour, optimisations, écarts aux maquettes

## Métadonnées
- **ID**: TASK-483
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-489, TASK-495, TASK-507, TASK-517, TASK-482
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

À mi-sprint sur ce qui est fusionné (US-065, US-064, US-059, US-067 et le début d'US-063) : audit UX/UI et accessibilité (axe-core dans les deux thèmes), audit technique (architecture, requêtes, tailles de classes), audit de sécurité (404 sur chaque route projet, traitement du fichier CSV non fiable, aucune donnée personnelle dans les journaux), mises à jour (`composer outdated`, `composer audit`, `importmap:audit`, images Docker et Playwright), optimisations (PHPUnit en deux jobs, axe-core en CI, image Alpine de production : décision consignée), écarts aux maquettes des écrans livrés via le tableau des fiches. Modèle `Tools/modele-rapport-audit.md`, rapport partiel au premier tiers du budget. Exigence du PO avant toute clôture.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-9-sources_fiche_projet/pre-cloture-mi-sprint.md`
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

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
