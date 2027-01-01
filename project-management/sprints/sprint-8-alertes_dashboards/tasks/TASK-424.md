# TASK-424: Prochaines échéances du périmètre et date du dernier contrôle

## Métadonnées
- **ID**: TASK-424
- **US**: US-055
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-407, TASK-417
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `ProchainesEcheancesHandler` : jalons (`ProchainJalonHandler`), échéances de facturation, actions de notes à échéance (`ActionsDeLaSemaineHandler`) et point hebdomadaire de la semaine, triés par date, cinq au plus sur 30 jours, périmètre appliqué dans la requête ; `DernierControle` lu par le handler de l'US-056. Aucune requête corrélée.

## Fichiers à créer ou modifier

- `src/Projet/Application/Accueil/ProchainesEcheances.php`
- `src/Projet/Application/Accueil/ProchainesEcheancesHandler.php`
- `src/Projet/Application/ProchainJalon/ProchainJalonHandler.php`
- `src/Projet/Application/ActionsSemaine/ActionsDeLaSemaineHandler.php`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-1, CA-3, CA-4 et CA-5 au niveau application
- [ ] cinq échéances au plus, triées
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
