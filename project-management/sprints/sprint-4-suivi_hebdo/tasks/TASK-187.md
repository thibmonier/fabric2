# TASK-187: Préférence theme_graphiques

## Métadonnées
- **ID**: TASK-187
- **US**: US-022
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Colonne `theme_graphiques` sur `preference_utilisateur` (clair par défaut) ; migration réversible.

## Fichiers à créer ou modifier

- `src/Acces/Domain/`
- `migrations/`

## Critères de validation

- [ ] migration up/down/up

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
