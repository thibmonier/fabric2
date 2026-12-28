# TASK-046: Thème sombre et sélecteur

## Métadonnées
- **ID**: TASK-046
- **US**: US-021
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-045
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Tokens du thème sombre issus de `design/theme.css`, attribut `data-theme` posé au rendu serveur (pas de flash, indépendant du mode système), sélecteur dans la navigation.

## Fichiers à créer ou modifier

- `templates/base.html.twig`
- `assets/styles/theme.css`

## Critères de validation

- [ ] CA-1 et CA-2 à l'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
