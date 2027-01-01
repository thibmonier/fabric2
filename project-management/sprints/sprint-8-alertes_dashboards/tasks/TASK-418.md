# TASK-418: API d'accusé de réception et de report des alertes

## Métadonnées
- **ID**: TASK-418
- **US**: US-054
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-416
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`POST /api/v1/alertes/{id}/accuse-reception`, `POST /api/v1/alertes/{id}/report`, `DELETE /api/v1/alertes/{id}/report`, mêmes handlers et voter que l'écran, 422 RFC 9457 par champ, 403 hors périmètre, `AlerteApi` expose `accusee`, `reporteeJusquAu`, `aggravee` ; OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/AlerteApi.php`
- `src/Projet/Presentation/Api/AlerteProvider.php`
- `src/Projet/Presentation/Api/AccuserAlerteProcessor.php`
- `src/Projet/Presentation/Api/ReporterAlerteProcessor.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-5 et CA-6 côté API
- [ ] Content-Type `application/json` exigé (415 sinon)
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
