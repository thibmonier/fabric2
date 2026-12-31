# TASK-313: Pré-clôture finale avant la PR : audits, mises à jour, écarts aux maquettes

## Métadonnées
- **ID**: TASK-313
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-311, TASK-312, TASK-329, TASK-333, TASK-357, TASK-366, TASK-375
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Même déroulé qu'à mi-sprint sur tout le sprint, avant d'ouvrir la PR : audits UX/UI, technique, sécurité, mises à jour, optimisations (requêtes de « Staffing » et de « Finance », `EXPLAIN` sur un jeu de 100 000 lignes, audit technique du sprint 6 constat 3), écarts aux maquettes. Les correctifs passent par une lane de correctifs.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-7-staffing_finance/pre-cloture.md`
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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
