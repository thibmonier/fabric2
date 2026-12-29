# TASK-191: Behat, contrastes et rendu sans JavaScript

## Métadonnées
- **ID**: TASK-191
- **US**: US-022
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-190
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

CA-1 à CA-5 ; tableau lisible sans JS ; contraste ≥ 3:1 mesuré dans les deux thèmes (axe-audit).

## Fichiers à créer ou modifier

- `features/projet/graphiques.feature`
- `Tools/axe-audit.mjs`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
