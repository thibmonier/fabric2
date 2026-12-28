# Tâches — Sprint 1 (walking skeleton)

> Statuts suivis dans `.bmad/sprint-status.yaml` (`to-do | in-progress | done | blocked`), jamais ici.

## Synthèse

| US | Titre | Points | Tâches | Heures |
|----|-------|--------|--------|--------|
| US-001 | Connexion par profil simulé et coque d'accueil | 5 | 6 | 12,5h |
| US-002 | Import CSV au format commun (projets et temps) | 8 | 9 | 22h |
| US-003 | Liste de mes projets avec consommé, mêmes droits à l'écran et dans l'API | 5 | 6 | 10h |
| - | Tâches transverses | - | 6 | 12h |
| **Total** | | **18** | **27** | **56,5h** |

## US-001 : Connexion par profil simulé et coque d'accueil (Epic EPIC-001, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-007 | [DB] | Module Acces : entité utilisateur et profils simulés | 2h | TASK-002 |
| TASK-008 | [BE] | Port IdentityProvider, authenticator et sessions PostgreSQL | 3h | TASK-007 |
| TASK-009 | [BE] | API session et moi (POST/DELETE /api/v1/session, GET /api/v1/moi) | 2h | TASK-008 |
| TASK-010 | [FE-WEB] | Page de choix du profil, coque base.html.twig et accueils CP/DP | 3h | TASK-008 |
| TASK-011 | [TEST] | Tests Behat CA-1 à CA-5 de US-001 | 2h | TASK-009, TASK-010 |
| TASK-012 | [REV] | Revue US-001 et export OpenAPI | 0,5h | TASK-011 |

**Total estimé** : 12,5h

## US-002 : Import CSV au format commun (projets et temps) (Epic EPIC-001, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-013 | [DB] | Entités d'import et de données projets/temps | 3h | TASK-007 |
| TASK-014 | [BE] | Domaine LotImport, LigneImport, VO Jours et validation par ligne | 3h | TASK-013 |
| TASK-015 | [BE] | Port SourceAdapter et CsvSourceAdapter | 3h | TASK-014 |
| TASK-016 | [BE] | Handler Messenger ImporterLot | 3h | TASK-015 |
| TASK-017 | [BE] | ImportVoter et API imports | 2h | TASK-016 |
| TASK-018 | [FE-WEB] | Écran Imports : dépôt et suivi | 3h | TASK-017 |
| TASK-019 | [TEST] | Tests Behat et parité des adaptateurs US-002 | 3h | TASK-018 |
| TASK-020 | [DOC] | Documentation du format commun et jeu fictif CSV | 1,5h | TASK-015 |
| TASK-021 | [REV] | Revue US-002 et export OpenAPI | 0,5h | TASK-019 |

**Total estimé** : 22h

## US-003 : Liste de mes projets avec consommé, mêmes droits à l'écran et dans l'API (Epic EPIC-001, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-022 | [BE] | ProjetVoter et filtrage par périmètre | 2h | TASK-013, TASK-008 |
| TASK-023 | [BE] | Requêtes ListerProjets (avec consommé) et VoirProjet | 2h | TASK-022 |
| TASK-024 | [BE] | API GET /api/v1/projets et /api/v1/projets/{id} | 1,5h | TASK-023 |
| TASK-025 | [FE-WEB] | ListeProjets (tableau triable) et page /projets/{id} | 2h | TASK-023 |
| TASK-026 | [TEST] | Tests Behat US-003 et premier test de parité écran/API | 2h | TASK-024, TASK-025 |
| TASK-027 | [REV] | Revue US-003, export OpenAPI et démonstration sur demo | 0,5h | TASK-026, TASK-005 |

**Total estimé** : 10h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-001 | [OPS] | Spike compatibilité API Platform 5 / Live Components × PHP 8.6 | 1h | - |
| TASK-002 | [OPS] | Squelette Symfony 8.2, Dockerfile FrankenPHP et compose.yaml | 3h | TASK-001 |
| TASK-003 | [OPS] | Outillage qualité (PHPStan, PHP-CS-Fixer, Deptrac, PHPUnit, Behat, Infection) | 2h | TASK-002 |
| TASK-004 | [OPS] | CI GitHub Actions | 3h | TASK-003 |
| TASK-005 | [OPS] | Déploiement demo sur Railway | 2h | TASK-004 |
| TASK-006 | [DOC] | README et CHANGELOG initial | 1h | TASK-002 |

**Total estimé** : 12h

## Graphe de dépendances

```mermaid
graph TD
    TASK-001 --> TASK-002
    TASK-002 --> TASK-003
    TASK-003 --> TASK-004
    TASK-004 --> TASK-005
    TASK-002 --> TASK-006
    TASK-002 --> TASK-007
    TASK-007 --> TASK-008
    TASK-008 --> TASK-009
    TASK-008 --> TASK-010
    TASK-009 --> TASK-011
    TASK-010 --> TASK-011
    TASK-011 --> TASK-012
    TASK-007 --> TASK-013
    TASK-013 --> TASK-014
    TASK-014 --> TASK-015
    TASK-015 --> TASK-016
    TASK-016 --> TASK-017
    TASK-017 --> TASK-018
    TASK-018 --> TASK-019
    TASK-015 --> TASK-020
    TASK-019 --> TASK-021
    TASK-013 --> TASK-022
    TASK-008 --> TASK-022
    TASK-022 --> TASK-023
    TASK-023 --> TASK-024
    TASK-023 --> TASK-025
    TASK-024 --> TASK-026
    TASK-025 --> TASK-026
    TASK-026 --> TASK-027
    TASK-005 --> TASK-027
```

Chemin critique : TASK-001 → 002 → 007 → 013 → 014 → 015 → 016 → 017 → 018 → 019 → 021, puis 022 → 023 → 024/025 → 026 → 027.

## Répartition par couche

| Type | Tâches | Heures |
|------|--------|--------|
| [OPS] | 5 | 11h |
| [DB] | 2 | 5h |
| [BE] | 9 | 21,5h |
| [FE-WEB] | 3 | 8h |
| [TEST] | 3 | 7h |
| [DOC] | 2 | 2,5h |
| [REV] | 3 | 1,5h |

## Conventions

- ID `TASK-[NNN]`, taille 0,5 h à 8 h, un responsable par tâche, au plus 2 tâches en cours.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do | in-progress | done | blocked`.
- Une tâche est terminée quand ses critères de validation et sa DoD sont cochés.
