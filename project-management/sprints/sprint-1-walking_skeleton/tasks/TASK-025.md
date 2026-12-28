# TASK-025: ListeProjets (tableau triable) et page /projets/{id}

## Métadonnées
- **ID**: TASK-025
- **US**: US-003
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-023
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Tableau accessible et triable (projets, consommé en jours au format français), page projet minimale avec 403 hors périmètre.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/`
- `templates/projets/`

## Critères de validation

- [x] CA-1, CA-2 et CA-4 à l'écran
- [x] axe-core sans erreur

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [x] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [x] Tests associés passent
- [x] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
