# TASK-219: Maquette de la liste des alertes et du détail d'une alerte

## Métadonnées
- **ID**: TASK-219
- **US**: US-017
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Aucun écran dédié : l'accueil CP montre 3 alertes avec leur explication résumée, sans liste complète (CA-1) ni détail ouvert (CA-2). Produire dans le canvas, en clair et en sombre : liste complète des alertes du périmètre (filtre par gravité, ancienneté, projet) et détail d'une alerte (règle, valeur, seuil, depuis quand, lien d'action) ; état vide ; mobile ; PO ; export.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/alertes-liste.html`
- `design/maquettes/alertes-liste-sombre.html`
- `project-management/backlog/user-stories/US-017-accueil-cp-alertes.md`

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

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
