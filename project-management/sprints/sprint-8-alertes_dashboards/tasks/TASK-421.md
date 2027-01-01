# TASK-421: Behat accusé de réception et report, parité écran/API

## Métadonnées
- **ID**: TASK-421
- **US**: US-054
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-418, TASK-419, TASK-420
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-6 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; horloge figée (report à J+5 puis J+6, aggravation orange vers rouge) ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/accueil/alertes-report.feature`
- `tests/Behat/AlertesContext.php`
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
