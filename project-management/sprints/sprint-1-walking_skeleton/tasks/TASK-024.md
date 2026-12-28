# TASK-024: API GET /api/v1/projets et /api/v1/projets/{id}

## Métadonnées
- **ID**: TASK-024
- **US**: US-003
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-023
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Provider API Platform appelant les requêtes de TASK-023 ; 403 en problem+json hors périmètre.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/`

## Critères de validation

- [ ] CA-3 et CA-5

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
