# TASK-351: API GET /api/v1/bu/staffing

## Métadonnées
- **ID**: TASK-351
- **US**: US-046
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-350
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Opération de lecture sur la couche `StatistiquesPresentation` (modèle : `ActiviteApi`, `ChiffresBuApi`), même handler et même voter que l'écran, 403 pour le CP, erreurs RFC 9457, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Api/StaffingBuApi.php`
- `src/Statistiques/Presentation/Api/StaffingBuProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-4 côté API : 403
- [ ] paramètre invalide : 422 RFC 9457
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
