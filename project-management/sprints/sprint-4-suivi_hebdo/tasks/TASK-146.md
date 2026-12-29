# TASK-146: Tables affectation et absence

## Métadonnées
- **ID**: TASK-146
- **US**: US-010
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Module Staffing : `Affectation` (collaborateur, projet, profil, semaine, jours, nature ferme/provisoire), `Absence` (sans motif) ; migration réversible.

## Fichiers à créer ou modifier

- `src/Staffing/Domain/`
- `src/Staffing/Infrastructure/Doctrine/`
- `migrations/`

## Critères de validation

- [ ] migration up/down/up
- [ ] aucune colonne « motif »

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
