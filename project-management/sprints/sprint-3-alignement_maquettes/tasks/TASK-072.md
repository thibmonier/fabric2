# TASK-072: Polices Plus Jakarta Sans auto-hébergées

## Métadonnées
- **ID**: TASK-072
- **US**: US-027
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

woff2 400/500/600/700 (sous-ensemble latin) dans assets/fonts/, `@font-face` avec `font-display: swap`, licence OFL jointe.

## Fichiers à créer ou modifier

- `assets/fonts/`
- `assets/styles/polices.css`

## Critères de validation

- [ ] la police est servie par l'application et appliquée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
