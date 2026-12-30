# TASK-293: Import Float planifié (Scheduler) et commande manuelle

## Métadonnées
- **ID**: TASK-293
- **US**: US-024
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-291, TASK-292
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Message `LancerImportFloat` géré en créant l'import (source `float_api`, type affectations) puis `PlanificateurImport::planifier` (même file que les imports CSV, 3 réessais puis file `failed`) ; `Schedule` quotidien à 06:00 Europe/Paris ; commande `app:importer-float` pour le lancement manuel. Activation : `FLOAT_API_TOKEN` présent → client réel, absent → simulé ; aucune valeur de clé dans le dépôt, variable documentée dans le README.

## Fichiers à créer ou modifier

- `src/Integration/Application/LancerImportFloat.php`
- `src/Integration/Application/LancerImportFloatHandler.php`
- `src/Integration/Infrastructure/Scheduler/PlanningImports.php`
- `src/Integration/Presentation/Cli/ImporterFloatCommand.php`
- `config/services.yaml`
- `config/packages/messenger.yaml`
- `README.md`

## Critères de validation

- [ ] CA-1 couvert avec l'adaptateur simulé
- [ ] choix réel/simulé testé par configuration
- [ ] aucun secret dans le dépôt

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
