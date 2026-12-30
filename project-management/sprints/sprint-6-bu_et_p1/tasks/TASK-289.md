# TASK-289: Maquette de l'écran Imports avec la source Float

## Métadonnées
- **ID**: TASK-289
- **US**: US-024
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`imports*.html` ne montrent que les sources CSV. Produire dans le canvas, en clair et en sombre : la source « Float » (type API, sans dépôt de fichier), le bouton « Lancer l'import Float » réservé à l'administrateur, un import Float appliqué, et un import rejeté pour jeton refusé (message sans jeton). PO ; export.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/imports-float.html`
- `design/maquettes/imports-float-sombre.html`
- `project-management/backlog/user-stories/US-024-connecteur-float-lecture-seule.md`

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

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
