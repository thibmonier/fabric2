# TASK-251: Pré-clôture finale avant la PR : audits, mises à jour, écarts aux maquettes

## Métadonnées
- **ID**: TASK-251
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-249, TASK-250, TASK-269, TASK-281, TASK-287, TASK-296, TASK-306
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Même déroulé qu'à mi-sprint, sur tout le sprint et avant d'ouvrir la PR : audits UX/UI, technique, sécurité (dont secrets : aucune clé dans le dépôt, journaux sans jeton, SSRF du connecteur Float, données envoyées à l'IA), mises à jour, optimisations (requêtes de la BU, `EXPLAIN` des agrégats mensuels), revue des écarts aux maquettes des écrans du sprint. Les correctifs passent par une lane de correctifs comme au sprint 5 (lanes F, G, H).

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-6-bu_et_p1/pre-cloture.md`
- `CHANGELOG.md`
- `docs/openapi.json`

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

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
