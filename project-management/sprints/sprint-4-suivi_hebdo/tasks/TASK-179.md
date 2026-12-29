# TASK-179: Table arbitrage

## Métadonnées
- **ID**: TASK-179
- **US**: US-015
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`Arbitrage` (cause, options ≥ 2, échéance, statut ouverte/tranchée, option retenue, réponse, auteur, date) avec `CHECK` ; migration réversible.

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
