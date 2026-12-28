# Projet

## Stack technique

```yaml
symfony: Symfony, Doctrine ORM, API Platform, Messenger, PHPUnit / Pest
php: PHP, Composer, PHPStan, Pest
docker: Docker, Docker Compose
```

## Qualité du code

- Tests > 80% couverture

### Symfony
- PHPStan (level max)
- PHP-CS-Fixer (PER-CS 3.0)
- PHPUnit / Pest
- DDD / Hexagonal

### PHP
- PHPStan (level max)
- PHP-CS-Fixer (PER-CS 3.0)
- Pest / PHPUnit

### Docker
- hadolint
- Multi-stage images, non-root user

## Gestion de projet

Backlog Scrum/BMAD dans `project-management/`. Agents, commandes, standards et conventions : `project-management/README.md`.
Points d'entrée : `/bear-workflow:plan`, `/bear-workflow:start`, `/bear-workflow:implement`, `/bear-workflow:status`, `/bear-gate:check`.
