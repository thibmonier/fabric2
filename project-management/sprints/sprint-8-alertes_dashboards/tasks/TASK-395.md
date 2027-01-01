# TASK-395: Behat et intégration des constats mineurs

## Métadonnées
- **ID**: TASK-395
- **US**: US-053
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-388, TASK-389, TASK-390, TASK-391, TASK-393, TASK-394
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-6 ; horloge figée dès la création de chaque test dépendant de la date (action du sprint 7) ; axe-core dans les deux thèmes sur Imports et l'en-tête.

## Fichiers à créer ou modifier

- `features/integration/import.feature`
- `features/accueil/constats-mineurs-s7.feature`
- `tests/Behat/ImportContext.php`
- `tests/Integration/`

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
