# TASK-174: API des notes

## Métadonnées
- **ID**: TASK-174
- **US**: US-014
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-173
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`GET/POST /api/v1/projets/{id}/notes?q=&type=` ; `ProjetVoter` (403 hors projet du CP) ; RFC 9457 ; OpenAPI.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/`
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
