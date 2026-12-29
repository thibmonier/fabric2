# TASK-239: API GET /api/v1/bu/activite?semaines=4

## Métadonnées
- **ID**: TASK-239
- **US**: US-019
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-238
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Nouvelle couche `StatistiquesPresentation` à déclarer dans Deptrac ; opération API Platform de lecture, voter directeur (403 pour le CP), RFC 9457, OpenAPI exporté ; aucun motif d'absence dans la réponse.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Api/ActiviteApi.php`
- `src/Statistiques/Presentation/Api/ActiviteProvider.php`
- `docs/openapi.json`
- `deptrac.yaml`

## Critères de validation

- [ ] CA-4 côté API
- [ ] 403 pour le CP

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
