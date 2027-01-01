# TASK-466: Lecture du cumul d'affectations du projet sur 26 semaines et API

## Métadonnées
- **ID**: TASK-466
- **US**: US-061
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-465
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `ConsulterStaffingHandler` et `DbalStaffingLecture` fournissent le cumul hebdomadaire (ferme et provisoire) jusqu'à 26 semaines et le reste à faire courant (`ResteAFaire`), en une requête, sans corrélée ; `GET /api/v1/projets/{id}/staffing` expose `ecartResteAFaire` et `dateFinResultante`, mêmes handler et voter que l'écran ; OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Application/Staffing/ConsulterStaffingHandler.php`
- `src/Projet/Application/Staffing/Staffing.php`
- `src/Projet/Infrastructure/Doctrine/DbalStaffingLecture.php`
- `src/Projet/Presentation/Api/`
- `docs/openapi.json`
- `tests/Integration/Projet/`

## Critères de validation

- [ ] CA-1 à CA-5 en intégration PostgreSQL
- [ ] parité API
- [ ] pas de requête corrélée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
