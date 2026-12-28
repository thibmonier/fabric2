# TASK-007: Module Acces : entité utilisateur et profils simulés

## Métadonnées
- **ID**: TASK-007
- **US**: US-001
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-002
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Entité Utilisateur (rôle CP, DP, ADMIN) dans `src/Acces`, migration versionnée et réversible, fixtures Foundry : Camille (CP), Dominique (DP), un administrateur.

## Fichiers à créer ou modifier

- `src/Acces/Domain/Utilisateur.php`
- `src/Acces/Infrastructure/Doctrine/`
- `migrations/`
- `src/Acces/Infrastructure/Fixtures/`

## Critères de validation

- [x] `doctrine:migrations:migrate` puis `migrate prev` fonctionnent
- [x] fixtures chargées sur demo

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
