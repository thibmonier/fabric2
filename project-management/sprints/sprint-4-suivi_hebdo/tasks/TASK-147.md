# TASK-147: Import CSV des affectations

## Métadonnées
- **ID**: TASK-147
- **US**: US-010
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-146
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Affectations et absences dans le format commun ; projet inconnu : anomalie `identifiant_inconnu` ; rejeu sans doublon.

## Fichiers à créer ou modifier

- `src/Integration/Application/ImporterLot/`
- `src/Staffing/Application/`
- `docs/format-commun.md`

## Critères de validation

- [ ] CA-4 couvert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
