# Changelog

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/). Versionnement : [SemVer](https://semver.org/lang/fr/).

## [Unreleased]

### Added

- Squelette Symfony 8.2 sur PHP 8.6 et FrankenPHP, image Docker multi-étapes non-root, `compose.yaml` (web, worker Messenger, PostgreSQL 17).
- Outillage qualité : PHPStan niveau max, PHP-CS-Fixer (PER-CS 3.0), Deptrac, PHPUnit, Behat, Infection.
- Pipeline CI GitHub Actions (qualité, tests, audit des dépendances, hadolint, image, scan Trivy).
- Sonde `/sante` et en-têtes de sécurité HTTP de base.
- ADR-006 : PHP 8.6 retenu après le spike de compatibilité.
- US-001 : connexion par profil simulé (Camille CP, Dominique DP, administrateur) sur `/connexion`, uniquement hors production.
- US-001 : coque d'accueil (navigation, nom de la personne connectée, zone d'annonces ARIA) et accueils distincts CP, DP et administrateur.
- US-001 : API `POST` et `DELETE /api/v1/session`, `GET /api/v1/moi` ; erreurs au format RFC 9457 ; contrat dans `docs/openapi.json`.
- US-001 : sessions en PostgreSQL, cookie `HttpOnly`, `Secure`, `SameSite=Lax`, expiration après 30 minutes d'inactivité.
- Migrations réversibles : utilisateurs, sessions, file Messenger.
- US-002 : import CSV au format commun (clients, collaborateurs, projets, lots, temps) : écran Imports (dépôt, suivi avec statut en toutes lettres, lignes et anomalies) et API `POST /api/v1/imports` (202) et `GET /api/v1/imports/{id}`, réservés à l'administrateur.
- US-002 : traitement en tâche de fond (Messenger, transport Doctrine) par paquets de 500, upsert sur (source, `cle_source`), lignes invalides écartées en anomalies « format » ou « valeur », fichier supprimé après traitement.
- US-002 : `docs/format-commun.md` (un exemple par type) et jeu fictif `fixtures/csv/` (12 projets dont 3 pour `camille-cp`).
- US-002 : migration réversible des tables source, import, anomalie, client, projet, lot, collaborateur et temps.
