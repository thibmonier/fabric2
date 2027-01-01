# TASK-345: Maquettes sombre et mobile de « Staffing et ressources »

## Métadonnées
- **ID**: TASK-345
- **US**: US-046
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`dashboard-staffing.html` n'existe qu'en clair et à 1 470 px. Produire dans le canvas, dans la charte et les tokens de `theme.css` : la version sombre (graphique de charge et capacité aux couleurs du thème sombre) et la version à 375 px (tuiles empilées, tableaux de personnes et de profils sans défilement horizontal de page), plus l'état « aucun besoin déclaré » et l'état « données absentes ». À valider par le PO avant l'intégration ; export dans `design/maquettes/`.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/dashboard-staffing-sprint7-sombre.html`
- `design/maquettes/dashboard-staffing-mobile.html`
- `design/maquettes/dashboard-staffing-mobile-sombre.html`
- `project-management/backlog/user-stories/US-046-ecran-staffing-ressources.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (sombre, mobile)
- [ ] écarts admis listés (simulation, site, pipeline, boutons d'action)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
