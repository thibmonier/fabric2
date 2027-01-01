# TASK-408: Planification horaire du contrôle des alertes

## Métadonnées
- **ID**: TASK-408
- **US**: US-056
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-407
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `PlanningAlertes` (`#[AsSchedule]`, `RecurringMessage::every('1 hour')`, modèle `PlanningImports`) et son handler ; le démarrage du worker `messenger:consume scheduler_default` est documenté dans le README et vérifié sur demo. Pas de `cron` (dépendance absente).

## Fichiers à créer ou modifier

- `src/Projet/Infrastructure/Scheduler/PlanningAlertes.php`
- `src/Projet/Infrastructure/Scheduler/ControlerAlertesPlanifieHandler.php`
- `src/Integration/Infrastructure/Scheduler/PlanningImports.php`
- `config/services.yaml`
- `README.md`
- `tests/Unit/Projet/Infrastructure/Scheduler/`

## Critères de validation

- [ ] CA-1 couvert en intégration
- [ ] README et ADR-011 à jour
- [ ] worker vérifié sur demo

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
