# TASK-358: Maquette du formulaire de déclaration d'un besoin

## Métadonnées
- **ID**: TASK-358
- **US**: US-047
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`staffing-projet*.html` montre « Besoin à couvrir » et « Besoin non couvert » mais pas le formulaire. Produire dans le canvas, en clair, en sombre et à 375 px : bouton « Déclarer un besoin », formulaire (profil, jours par semaine, du, au, certitude ferme ou probable), messages d'erreur par champ, ligne de besoin avec suppression. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/staffing-besoin.html`
- `design/maquettes/staffing-besoin-sombre.html`
- `project-management/backlog/user-stories/US-047-declarer-besoin.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
