# TASK-166: Table jalon et confiance du point

## Métadonnées
- **ID**: TASK-166
- **US**: US-013
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-153
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`Jalon` (date prévue, date précédente) ; `point_hebdo.confiance_jalon` avec `CHECK 1..5` ; migration réversible.

## Fichiers à créer ou modifier

- `src/Projet/Domain/`
- `migrations/`

## Critères de validation

- [ ] migration up/down/up
- [ ] CHECK testé

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
