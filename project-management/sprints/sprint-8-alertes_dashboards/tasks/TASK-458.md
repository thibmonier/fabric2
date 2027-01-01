# TASK-458: API des risques d'un projet

## Métadonnées
- **ID**: TASK-458
- **US**: US-060
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-456
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`GET` et `POST /api/v1/projets/{projetId}/risques`, `POST …/risques/{id}/cloture`, mêmes handlers et voter que l'écran, 422 RFC 9457 par champ, 403 hors périmètre, Content-Type `application/json` exigé, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/RisquesApi.php`
- `src/Projet/Presentation/Api/DeclarerRisqueProcessor.php`
- `src/Projet/Presentation/Api/RisquesProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-2, CA-3 et CA-6 côté API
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
