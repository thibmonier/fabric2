# TASK-311: Pré-clôture à mi-sprint : audits, mises à jour, écarts aux maquettes

## Métadonnées
- **ID**: TASK-311
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-344, TASK-324, TASK-318
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

À mi-sprint sur ce qui est déjà fusionné (US-042, US-043, US-049, US-050 et le début d'US-044) : audit UX/UI, audit technique (architecture, qualité, requêtes), audit de sécurité (dont les appels réels à Float et à Anthropic, journaux sans secret), mises à jour de dépendances (`composer outdated`, `composer audit`), écarts aux maquettes des écrans livrés. Un audit par périmètre avec son propre budget de tours. Les correctifs sont rangés dans la lane de leur périmètre.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-7-staffing_finance/pre-cloture-mi-sprint.md`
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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
