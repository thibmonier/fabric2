# TASK-485: Pré-clôture finale avant la PR : audits, mises à jour, optimisations, écarts aux maquettes

## Métadonnées
- **ID**: TASK-485
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-483, TASK-484, TASK-532, TASK-501, TASK-538, TASK-545, TASK-554, TASK-521
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Même déroulé qu'à mi-sprint sur tout le sprint, avant d'ouvrir la PR : audits UX/UI, technique, sécurité, mises à jour, optimisations (requêtes de la confrontation par profil et des écarts entre sources, `EXPLAIN` sur un jeu de 100 000 lignes), écarts aux maquettes, mise à jour du PRD (FR-003, 019, 022, 042, 054, 055, 056 implémentées ; FR-032 : import par CSV) et de l'OpenAPI. Les correctifs passent par une lane de correctifs. Exigence du PO avant toute clôture.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-9-sources_fiche_projet/pre-cloture.md`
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

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
