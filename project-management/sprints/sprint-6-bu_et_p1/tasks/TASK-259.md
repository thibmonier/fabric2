# TASK-259: Plan des écrans de la fiche projet et écarts admis

## Métadonnées
- **ID**: TASK-259
- **US**: US-040
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Relire `fiche-projet.html`, `fiche-projet-sombre.html`, `fiche-projet-marge-masquee*.html`, `fiche-projet-sombre-graphiques-sombres.html` et les cinq sous-écrans (`saisie-reste-a-faire`, `fil-notes`, `echeancier-projet`, `staffing-projet`, `arbitrage`, chacun en clair et en sombre). Fixer l'ordre des sections de la fiche, les routes des sous-écrans (`/projets/{id}/reste-a-faire`, `/notes`, `/echeancier`, `/staffing`, `/arbitrage`), les liens de la fiche vers chacun, et consigner les écarts admis (aucune maquette mobile de la fiche : couverte par l'outil à 375 px). Mettre à jour la fiche US-040 au format des autres fiches (sections Écarts admis, Tasks, Progression, DoD).

## Fichiers à créer ou modifier

- `project-management/backlog/user-stories/US-040-fiche-projet-maquette.md`
- `design/maquettes/fiche-projet.html`

## Critères de validation

- [ ] ordre des sections et routes consignés
- [ ] écarts listés
- [ ] fiche US-040 au format des autres fiches

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
