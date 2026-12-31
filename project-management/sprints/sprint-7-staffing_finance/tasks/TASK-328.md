# TASK-328: Behat des sous-lignes et parité écran/API

## Métadonnées
- **ID**: TASK-328
- **US**: US-044
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-327
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

CA-1 à CA-4 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; jeu fictif : un mois avec échéances et une semaine avec personnes sans mission (voir tâche de fixtures de l'US-046).

## Fichiers à créer ou modifier

- `features/accueil/chiffres-bu-sous-lignes.feature`
- `tests/Behat/ChiffresBuContext.php`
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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
