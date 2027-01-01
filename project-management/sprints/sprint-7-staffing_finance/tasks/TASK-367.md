# TASK-367: Maquettes sombre et mobile de « Finance »

## Métadonnées
- **ID**: TASK-367
- **US**: US-048
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`dashboard-finance.html` n'existe qu'en clair et à 1 470 px. Produire dans le canvas, dans la charte et les tokens : la version sombre (graphiques aux couleurs du thème sombre) et la version à 375 px (tuiles empilées, tableau par projet lisible sans défilement horizontal de page), plus l'état « coûts masqués » (colonnes de marge absentes) et l'état « aucune donnée ». À valider par le PO avant intégration.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/dashboard-finance-sprint7-sombre.html`
- `design/maquettes/dashboard-finance-mobile.html`
- `design/maquettes/dashboard-finance-mobile-sombre.html`
- `design/maquettes/dashboard-finance-marge-masquee.html`
- `project-management/backlog/user-stories/US-048-ecran-finance.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (sombre, mobile, marge masquée)
- [ ] écarts admis listés (export CSV, site, impression)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
