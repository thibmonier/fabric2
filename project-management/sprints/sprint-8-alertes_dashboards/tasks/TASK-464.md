# TASK-464: Maquette de la confrontation du staffing prévu et du reste à faire

## Métadonnées
- **ID**: TASK-464
- **US**: US-061
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Produire dans le canvas, dans la charte et les tokens : carte « Staffing prévu et reste à faire » du staffing du projet (reste à faire, affecté ferme, affecté provisoire, écart signé en jours, date de fin résultante, écart avec la fin contractuelle), états « Non couvert » et « Reste à faire non saisi », rappel sur la fiche ; clair, sombre, 375 px. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/staffing-projet-confrontation.html`
- `design/maquettes/staffing-projet-confrontation-sombre.html`
- `design/maquettes/staffing-projet-confrontation-mobile.html`
- `project-management/backlog/user-stories/US-061-staffing-prevu-reste-a-faire.md`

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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
