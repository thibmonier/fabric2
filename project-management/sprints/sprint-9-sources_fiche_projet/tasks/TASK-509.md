# TASK-509: Maquette de la carte « Float (export CSV) » de l'écran Imports

## Métadonnées
- **ID**: TASK-509
- **US**: US-067
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Produire dans le canvas, dans la charte et les tokens : carte de dépôt de l'export Float sur l'écran Imports (consigne de format, taille maximale), résumé après lecture (organisation, date d'export, 12 semaines, personnes, affectations, absences, anomalies), états « Fichier refusé » (ligne fautive nommée) et « Rejeu sans changement » ; clair, sombre, 375 px. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/imports-float-csv.html`
- `design/maquettes/imports-float-csv-sombre.html`
- `design/maquettes/imports-float-csv-mobile.html`
- `design/maquettes/imports-float-csv-refuse.html`
- `project-management/backlog/user-stories/US-067-import-csv-float-people.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile, refus)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
