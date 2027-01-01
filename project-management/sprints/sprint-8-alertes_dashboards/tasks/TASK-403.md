# TASK-403: Behat des écarts de la démonstration du sprint 7

## Métadonnées
- **ID**: TASK-403
- **US**: US-051
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-397, TASK-398, TASK-399, TASK-400, TASK-401, TASK-402
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-6 ; horloge figée au 1er du mois ; phrases préfixées « Sur l'accueil du directeur, … » ; axe-core sur `/staffing` et `/finance` dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/accueil/ecarts-demo-sprint-7.feature`
- `tests/Behat/EcartsDemoSprint7Context.php`
- `tests/Behat/ChiffresBuContext.php`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
