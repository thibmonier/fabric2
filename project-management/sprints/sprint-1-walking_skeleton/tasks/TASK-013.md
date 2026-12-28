# TASK-013: Entités d'import et de données projets/temps

## Métadonnées
- **ID**: TASK-013
- **US**: US-002
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-007
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Entités Source, Import, Anomalie (Integration), Collaborateur, Temps (Staffing), Client, Projet, Lot (Projet) selon l'ERD ; `UNIQUE (source_id, cle_source)` ; migration versionnée et réversible.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Doctrine/`
- `src/Projet/Infrastructure/Doctrine/`
- `src/Staffing/Infrastructure/Doctrine/`
- `migrations/`

## Critères de validation

- [ ] contraintes et index de l'ERD présents
- [ ] migration réversible

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
