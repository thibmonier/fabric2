# TASK-003: Outillage qualité (PHPStan, PHP-CS-Fixer, Deptrac, PHPUnit, Behat, Infection)

## Métadonnées
- **ID**: TASK-003
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-002
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Installer et configurer PHPStan niveau max, PHP-CS-Fixer PER-CS 3.0, Deptrac (Domain ne dépend que de Shared\Domain), PHPUnit, Behat, Zenstruck Foundry, Infection. Scripts composer pour chaque outil.

## Fichiers à créer ou modifier

- `phpstan.dist.neon`
- `.php-cs-fixer.dist.php`
- `deptrac.yaml`
- `phpunit.dist.xml`
- `behat.yml.dist`
- `infection.json5`

## Critères de validation

- [ ] chaque outil passe sur le squelette via `docker compose exec`

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
