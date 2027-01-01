# TASK-462: Behat des risques majeurs, de l'action échue en tête du point et parité API

## Métadonnées
- **ID**: TASK-462
- **US**: US-060
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-459, TASK-460, TASK-458, TASK-461
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-6 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; horloge figée (l'action devient échue, puis le risque est clos) ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/projet/risques.feature`
- `tests/Behat/RisquesContext.php`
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
