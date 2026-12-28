# TASK-034: API correspondances et anomalies

## Métadonnées
- **ID**: TASK-034
- **US**: US-004
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-033
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`GET`/`PUT /api/v1/correspondances` et `GET /api/v1/imports/{id}/anomalies`, administrateur seul (`ImportVoter`), erreurs RFC 9457.

## Fichiers à créer ou modifier

- `src/Integration/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] 403 pour le CP
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
