# TASK-441: Maquette de la barre de filtres commune aux trois dashboards

## Métadonnées
- **ID**: TASK-441
- **US**: US-058
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Produire dans le canvas, dans la charte et les tokens : barre de filtres commune (listes, résumé du filtre actif sous forme de puces, « Réinitialiser les filtres »), déclinée sur Projets, Staffing et Finance, clair, sombre et 375 px (filtres repliés), plus l'état « Aucun résultat pour ce filtre ». À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/dashboard-filtres.html`
- `design/maquettes/dashboard-filtres-sombre.html`
- `design/maquettes/dashboard-filtres-mobile.html`
- `design/maquettes/dashboard-filtres-aucun-resultat.html`
- `project-management/backlog/user-stories/US-058-filtres-dashboards.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile, aucun résultat)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
