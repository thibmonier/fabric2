# TASK-188: API de la préférence graphiques sombres

## Métadonnées
- **ID**: TASK-188
- **US**: US-022
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-187
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`PUT /api/v1/moi/preferences` accepte `theme_graphiques` (`clair` ou `sombre`, 422 sinon) ; `GET /api/v1/moi` l'expose.

## Fichiers à créer ou modifier

- `src/Acces/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-2 côté API

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
