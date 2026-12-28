# Changelog

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/). Versionnement : [SemVer](https://semver.org/lang/fr/).

## [Unreleased]

### Added

- Squelette Symfony 8.2 sur PHP 8.6 et FrankenPHP, image Docker multi-étapes non-root, `compose.yaml` (web, worker Messenger, PostgreSQL 17).
- Outillage qualité : PHPStan niveau max, PHP-CS-Fixer (PER-CS 3.0), Deptrac, PHPUnit, Behat, Infection.
- Pipeline CI GitHub Actions (qualité, tests, audit des dépendances, hadolint, image, scan Trivy).
- Sonde `/sante` et en-têtes de sécurité HTTP de base.
- ADR-006 : PHP 8.6 retenu après le spike de compatibilité.
