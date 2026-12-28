# TASK-001: Spike compatibilité API Platform 5 / Live Components × PHP 8.6

## Métadonnées
- **ID**: TASK-001
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Vérifier que API Platform 5, Symfony UX Live Components, Doctrine ORM 3 et FrankenPHP 1.14 s'installent et démarrent sous PHP 8.6. Décider PHP 8.6 ou repli 8.5 et consigner la décision (ADR si repli).

## Fichiers à créer ou modifier

- `docs/adr/ADR-006-version-php.md (si repli)`

## Critères de validation

- [x] `composer require` des paquets cibles sans conflit sous PHP 8.6, ou repli 8.5 décidé et documenté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
