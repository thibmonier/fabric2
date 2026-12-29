# TASK-143: Behat échéancier et parité écran/API

## Métadonnées
- **ID**: TASK-143
- **US**: US-009
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-140, TASK-141, TASK-142
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

CA-1 à CA-5 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; axe-core.

## Fichiers à créer ou modifier

- `features/projet/echeancier.feature`
- `tests/Behat/EcheancierContext.php`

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

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
