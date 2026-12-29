# TASK-171: Maquette du fil de notes (filtres, recherche, saisie) et écarts admis

## Métadonnées
- **ID**: TASK-171
- **US**: US-014
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-126
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Seul le bloc « Notes et décisions » de `fiche-projet.html` existe : produire dans le canvas le fil complet (saisie typée note/décision/action, recherche, filtre par type, état vide, mobile) en clair et en sombre, validation du PO, export.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/fil-notes.html`
- `design/maquettes/fil-notes-sombre.html`
- `project-management/backlog/user-stories/US-014-fil-notes.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
