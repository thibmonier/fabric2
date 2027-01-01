# TASK-427: Behat de l'accueil sans alerte et parité API

## Métadonnées
- **ID**: TASK-427
- **US**: US-055
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-425, TASK-426
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-5 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; horloge figée ; le directeur voit le même dernier contrôle que l'administrateur.

## Fichiers à créer ou modifier

- `features/accueil/accueil-sans-alerte.feature`
- `tests/Behat/AccueilContext.php`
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
