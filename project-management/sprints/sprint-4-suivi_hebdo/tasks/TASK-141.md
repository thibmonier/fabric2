# TASK-141: API des échéances

## Métadonnées
- **ID**: TASK-141
- **US**: US-009
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-139
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`GET /api/v1/projets/{id}/echeances` : `ProjetVoter`, mêmes handlers que l'écran, erreurs RFC 9457, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] 403 hors périmètre du CP

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
