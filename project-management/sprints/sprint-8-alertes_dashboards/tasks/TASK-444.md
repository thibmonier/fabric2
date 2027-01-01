# TASK-444: Paramètres de filtre des API des trois dashboards

## Métadonnées
- **ID**: TASK-444
- **US**: US-058
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-443
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`GET /api/v1/bu/projets`, `/bu/staffing` et `/bu/finance` acceptent `client`, `type`, `chefProjet`, `sante` selon l'écran, listes fermées, 422 RFC 9457 sur une valeur inconnue (CA-5), mêmes handlers que les écrans ; OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Api/ProjetsBuProvider.php`
- `src/Statistiques/Presentation/Api/RessourcesProvider.php`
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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
