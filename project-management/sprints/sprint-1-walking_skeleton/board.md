# Sprint 1 - Kanban Board

> **Vue générée** : régénérée depuis `.bmad/sprint-status.yaml` par `/bear-workflow:status --board`. Ne pas éditer à la main.
> **Sprint Goal**: Un administrateur importe un CSV fictif et un chef de projet voit, avec ses seuls droits, la liste de ses projets et leur consommé, à l'écran comme dans l'API, sur l'environnement demo.
> **Période**: 2026-12-28 → 2027-01-08

---

## to-do

_Aucune tâche_

---

## in-progress

_Aucune tâche_

---

## done

| ID | US | Tâche | Estimation |
|----|-----|-------|------------|
| TASK-001 | transverse | Spike compatibilité API Platform 5 / Live Components × PHP 8.6 | 1h |
| TASK-002 | transverse | Squelette Symfony 8.2, Dockerfile FrankenPHP et compose.yaml | 3h |
| TASK-003 | transverse | Outillage qualité (PHPStan, PHP-CS-Fixer, Deptrac, PHPUnit, Behat, Infection) | 2h |
| TASK-004 | transverse | CI GitHub Actions | 3h |
| TASK-006 | transverse | README et CHANGELOG initial | 1h |
| TASK-007 | US-001 | Module Acces : entité utilisateur et profils simulés | 2h |
| TASK-008 | US-001 | Port IdentityProvider, authenticator et sessions PostgreSQL | 3h |
| TASK-009 | US-001 | API session et moi (POST/DELETE /api/v1/session, GET /api/v1/moi) | 2h |
| TASK-010 | US-001 | Page de choix du profil, coque base.html.twig et accueils CP/DP | 3h |
| TASK-011 | US-001 | Tests Behat CA-1 à CA-5 de US-001 | 2h |
| TASK-012 | US-001 | Revue US-001 et export OpenAPI | 0,5h |
| TASK-013 | US-002 | Entités d'import et de données projets/temps | 3h |
| TASK-014 | US-002 | Domaine LotImport, LigneImport, VO Jours et validation par ligne | 3h |
| TASK-015 | US-002 | Port SourceAdapter et CsvSourceAdapter | 3h |
| TASK-016 | US-002 | Handler Messenger ImporterLot | 3h |
| TASK-017 | US-002 | ImportVoter et API imports | 2h |
| TASK-018 | US-002 | Écran Imports : dépôt et suivi | 3h |
| TASK-019 | US-002 | Tests Behat et parité des adaptateurs US-002 | 3h |
| TASK-020 | US-002 | Documentation du format commun et jeu fictif CSV | 1,5h |
| TASK-021 | US-002 | Revue US-002 et export OpenAPI | 0,5h |
| TASK-022 | US-003 | ProjetVoter et filtrage par périmètre | 2h |
| TASK-023 | US-003 | Requêtes ListerProjets (avec consommé) et VoirProjet | 2h |
| TASK-024 | US-003 | API GET /api/v1/projets et /api/v1/projets/{id} | 1,5h |
| TASK-025 | US-003 | ListeProjets (tableau triable) et page /projets/{id} | 2h |
| TASK-026 | US-003 | Tests Behat US-003 et premier test de parité écran/API | 2h |

---

## blocked

| ID | US | Tâche | Estimation |
|----|-----|-------|------------|
| TASK-005 | transverse | Déploiement demo sur Railway | 2h |
| TASK-027 | US-003 | Revue US-003, export OpenAPI et démonstration sur demo | 0,5h |

---

## Métriques

- **Tâches** : 27 au total | 25 terminées (92%) | 2 bloquées (TASK-005 déploiement Railway, TASK-027 démo demo)
- **Heures** : 56,5h estimées | 54h terminées | 2,5h restantes
- **Points** : 18/18 livrés (PR #1 mergée)

## User Stories du Sprint

| US | Points | Statut | Tasks |
|----|--------|--------|-------|
| US-001 | 5 | done | 6/6 |
| US-002 | 8 | done | 9/9 |
| US-003 | 5 | done | 5/6 |

_Dernière génération: 2026-12-28_
