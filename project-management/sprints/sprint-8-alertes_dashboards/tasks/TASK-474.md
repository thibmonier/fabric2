# TASK-474: Requête ConsulterTemps, droit du projet et API

## Métadonnées
- **ID**: TASK-474
- **US**: US-062
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-473
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `ConsulterTempsHandler` (découpage et période validés dans une liste fermée, noms par `NomsCollaborateurs`, fraîcheur de la source), droit `PROJET_VOIR` par le voter (CA-5) ; `GET /api/v1/projets/{id}/temps?decoupage=&du=&au=` mêmes handler et voter que l'écran, 422 RFC 9457, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Application/ConsulterTemps/ConsulterTempsHandler.php`
- `src/Projet/Application/ConsulterTemps/TempsDuProjet.php`
- `src/Projet/Presentation/Api/TempsApi.php`
- `src/Projet/Presentation/Api/TempsProvider.php`
- `docs/openapi.json`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-1 à CA-5 au niveau application
- [ ] paramètres hors liste refusés (422)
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
