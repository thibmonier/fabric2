# TASK-429: Maquettes sombre, mobile et états du dashboard Projets

## Métadonnées
- **ID**: TASK-429
- **US**: US-057
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`dashboard-projets.html` n'existe qu'en clair et à 1 470 px. Produire dans le canvas, dans la charte et les tokens : version sombre, version à 375 px (tuiles empilées, tableau des projets sans défilement horizontal de page), états « aucun projet actif » et « marge masquée » (tuile, nuage et colonne absents), et le nuage « marge selon la dérive » avec son tableau de données. À valider par le PO avant l'intégration ; copies dans `design/maquettes/`.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/dashboard-projets-sombre.html`
- `design/maquettes/dashboard-projets-mobile.html`
- `design/maquettes/dashboard-projets-mobile-sombre.html`
- `design/maquettes/dashboard-projets-marge-masquee.html`
- `design/maquettes/dashboard-projets-aucun-projet.html`
- `project-management/backlog/user-stories/US-057-dashboard-projets.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (sombre, mobile, marge masquée, aucun projet)
- [ ] écarts admis listés (export CSV, site)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
