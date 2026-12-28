# TASK-057: API du reste à faire

## Métadonnées
- **ID**: TASK-057
- **US**: US-007
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-056
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`POST`/`GET /api/v1/lots/{id}/restes-a-faire`, même handler que l'écran.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-3 couvert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
