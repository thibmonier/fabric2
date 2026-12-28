# TASK-002: Squelette Symfony 8.2, Dockerfile FrankenPHP et compose.yaml

## Métadonnées
- **ID**: TASK-002
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Créer le projet Symfony 8.2 avec les modules `src/{Acces,Integration,Projet,Staffing,Shared}` (Domain/Application/Infrastructure/Presentation). Dockerfile multi-stage FrankenPHP, utilisateur non-root ; compose.yaml avec PostgreSQL 17 et un service worker Messenger.

## Fichiers à créer ou modifier

- `composer.json`
- `Dockerfile`
- `compose.yaml`
- `config/packages/*.yaml`
- `src/Shared/`

## Critères de validation

- [ ] `docker compose up` sert la page d'accueil Symfony
- [ ] hadolint sans erreur
- [ ] le conteneur tourne en non-root

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
