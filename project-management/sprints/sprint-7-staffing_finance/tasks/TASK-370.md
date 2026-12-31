# TASK-370: API GET /api/v1/bu/finance

## Métadonnées
- **ID**: TASK-370
- **US**: US-048
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-369
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Opération de lecture sur la couche `StatistiquesPresentation`, même handler et même voter que l'écran, 403 pour le CP, 422 RFC 9457 sur les paramètres, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Api/FinanceApi.php`
- `src/Statistiques/Presentation/Api/FinanceProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-5 et CA-6 côté API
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
