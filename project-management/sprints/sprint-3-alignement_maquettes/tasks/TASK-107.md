# TASK-107: Behat saisie du RAF

## Métadonnées
- **ID**: TASK-107
- **US**: US-033
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-105, TASK-106
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

CA-1 à CA-4 ; scénarios RAF existants adaptés ; axe-core.

## Fichiers à créer ou modifier

- `features/projet/reste-a-faire.feature`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
