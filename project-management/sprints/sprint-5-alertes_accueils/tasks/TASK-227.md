# TASK-227: Behat accueil CP, parité écran/API, performance et requêtes SQL

## Métadonnées
- **ID**: TASK-227
- **US**: US-017
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-223, TASK-225, TASK-226, TASK-224, TASK-193
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

CA-1 à CA-5 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; accueil < 2 s (p95) sur le jeu fictif, ≤ 15 requêtes SQL ; axe-core.

## Fichiers à créer ou modifier

- `features/accueil/alertes-chef-de-projet.feature`
- `tests/Behat/AlertesAccueilContext.php`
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

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
