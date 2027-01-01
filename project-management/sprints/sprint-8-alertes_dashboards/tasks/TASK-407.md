# TASK-407: Contrôle de tous les projets et règle de retard de 24 heures

## Métadonnées
- **ID**: TASK-407
- **US**: US-056
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-406
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `ControlerAlertesHandler` évalue chaque projet par `EvaluerReglesProjetHandler` (un échec n'arrête pas les autres), enregistre une ligne `controle_alertes` (`reussi`, `partiel`, `echec`) ; règle pure `ControleEnRetard(dernierReussi, maintenant, 24 h)` à horloge injectée ; journalisation `critical` sans donnée personnelle quand le retard est constaté. Port `ControlesAlertesRepository` (Domain) et `DbalControlesAlertesRepository`.

## Fichiers à créer ou modifier

- `src/Projet/Application/ControlerAlertes/ControlerAlertesHandler.php`
- `src/Projet/Domain/ControleAlertes.php`
- `src/Projet/Domain/ControleEnRetard.php`
- `src/Projet/Domain/ControlesAlertesRepository.php`
- `src/Projet/Infrastructure/Doctrine/DbalControlesAlertesRepository.php`
- `src/Projet/Application/EvaluerRegles/EvaluerReglesProjetHandler.php`
- `tests/Unit/Projet/`

## Critères de validation

- [ ] CA-1, CA-2, CA-3 et CA-4 au niveau application
- [ ] règle de 24 h testée aux bornes (23 h 59, 24 h, 24 h 01)
- [ ] aucune donnée personnelle journalisée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
