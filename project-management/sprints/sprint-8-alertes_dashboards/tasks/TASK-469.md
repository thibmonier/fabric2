# TASK-469: Behat de la confrontation staffing / reste à faire et parité API

## Métadonnées
- **ID**: TASK-469
- **US**: US-061
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-467, TASK-468
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-5 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; axe-core dans les deux thèmes ; le reste à faire saisi change l'écart affiché.

## Fichiers à créer ou modifier

- `features/projet/staffing-reste-a-faire.feature`
- `tests/Behat/StaffingContext.php`
- `tests/Integration/Parite/`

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
