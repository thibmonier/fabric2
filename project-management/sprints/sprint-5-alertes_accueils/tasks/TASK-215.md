# TASK-215: File d'échec visible sur l'écran Imports

## Métadonnées
- **ID**: TASK-215
- **US**: US-016
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-214
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Bloc « Recalculs en échec » sur `imports/index` (état vide, date, projet, motif), au style des lots d'import.

## Fichiers à créer ou modifier

- `templates/imports/index.html.twig`
- `templates/components/ResumeImports.html.twig`
- `assets/styles/page.css`

## Critères de validation

- [ ] conforme à la charte, thème clair et sombre
- [ ] texte en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
