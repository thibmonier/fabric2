# TASK-135: Behat des cinq écarts

## Métadonnées
- **ID**: TASK-135
- **US**: US-038
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-130, TASK-131, TASK-133, TASK-134
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Un scénario par critère, phrases préfixées par écran ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/integration/`
- `features/accueil/`
- `features/projet/liste.feature`
- `tests/Behat/`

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
