# TASK-434: API GET /api/v1/bu/projets

## Métadonnées
- **ID**: TASK-434
- **US**: US-057
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-433
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Opération de lecture sur la couche `StatistiquesPresentation` (modèle : `FinanceApi`), même handler et même voter que l'écran, 403 pour le chef de projet, 422 RFC 9457 sur les paramètres, coûts masqués absents de la réponse, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Api/ProjetsBuApi.php`
- `src/Statistiques/Presentation/Api/ProjetsBuProvider.php`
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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
