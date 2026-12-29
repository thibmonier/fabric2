# TASK-181: API des arbitrages et voter

## Métadonnées
- **ID**: TASK-181
- **US**: US-015
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-180
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`POST /api/v1/projets/{id}/arbitrages`, `POST /api/v1/arbitrages/{id}/reponse` ; réponse du CP : 403 ; RFC 9457 ; OpenAPI.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/`
- `src/Projet/Infrastructure/Security/`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-5 côté API

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
