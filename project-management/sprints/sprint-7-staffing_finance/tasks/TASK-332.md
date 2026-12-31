# TASK-332: Behat de la marge à terminaison et parité API

## Métadonnées
- **ID**: TASK-332
- **US**: US-045
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-331
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

CA-1 à CA-3 sur la fiche projet ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses.

## Fichiers à créer ou modifier

- `features/projet/fiche-projet.feature`
- `tests/Behat/FicheProjetContext.php`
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
