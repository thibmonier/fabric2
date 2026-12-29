# TASK-152: Maquette sombre du point hebdomadaire et écarts admis

## Métadonnées
- **ID**: TASK-152
- **US**: US-011
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-126
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`point-hebdomadaire.html` n'existe qu'en clair : produire la variante sombre et le mobile 375 px dans le canvas (charte, tokens de `theme.css`), la faire valider par le PO et l'exporter ; consigner les écarts admis.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/point-hebdomadaire-sombre.html`
- `project-management/backlog/user-stories/US-011-point-hebdo-prerempli.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copie HTML sombre versionnée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
