# TASK-160: Table cotation

## Métadonnées
- **ID**: TASK-160
- **US**: US-012
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-153
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`Cotation` (axe : délais, périmètre et qualité, budget, relation client ; niveau ; tendance), `UNIQUE (point_hebdo_id, axe)` ; justification du statut global sur `point_hebdo` ; migration réversible.

## Fichiers à créer ou modifier

- `src/Projet/Domain/`
- `migrations/`

## Critères de validation

- [ ] migration up/down/up

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
