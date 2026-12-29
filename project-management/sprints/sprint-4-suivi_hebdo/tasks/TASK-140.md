# TASK-140: Import des échéances et anomalie incohérente

## Métadonnées
- **ID**: TASK-140
- **US**: US-009
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-138
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Ligne d'échéance dans le format commun (US-002) ; une échéance encaissée sans date de facturation devient une anomalie non appliquée.

## Fichiers à créer ou modifier

- `src/Integration/Application/ImporterLot/`
- `docs/format-commun.md`

## Critères de validation

- [ ] CA-5 couvert
- [ ] rejeu sans doublon

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
