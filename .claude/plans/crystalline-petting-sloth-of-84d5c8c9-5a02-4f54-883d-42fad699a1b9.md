# Démarrage du sprint 1 — walking skeleton

## Context

`/bear-workflow:start 1`. Projet greenfield : le dépôt git existe mais n'a aucun commit et aucun code. Le dossier `project-management/sprints/sprint-1-walking_skeleton/` contient déjà `sprint-goal.md` (prévisionnel : 29 points, 6 stories, capacité hypothétique de 30 points) et `sprint-dependencies.md`. `.bmad/sprint-status.yaml` est encore à `sprint-0` avec les 25 stories en `backlog`.

**Capacité confirmée par l'utilisateur** : temps plein, une personne, du 28/12/2026 au 08/01/2027. Cela fait 9 jours ouvrés (le 1er janvier est férié), soit 9 × 7 h × 80 % ≈ **50 à 55 h**. Les 29 points prévus représentent environ 120 h : le périmètre est donc réduit.

### Périmètre retenu : 18 points

| Ordre | US | Points | Raison |
|---|---|---|---|
| 1 | US-001 Connexion profil simulé + coque (+ squelette, CI, demo) | 5 | socle |
| 2 | US-002 Import CSV format commun | 8 | alimente les données |
| 3 | US-003 Liste de mes projets, droits écran = API | 5 | ferme l'objectif du sprint |

**Remis au backlog** (`sprint_id: null`, à replanifier en tête du sprint 2) : US-004 (5), US-005 (3) et US-021 (3). L'objectif du sprint ne change pas : « un administrateur importe un CSV fictif et un CP voit, avec ses seuls droits, ses projets et leur consommé, à l'écran comme dans l'API, sur demo ». Aucune de ces trois stories n'est nécessaire pour l'atteindre.

### Réponses par défaut aux questions « Conversation » (à confirmer pendant l'implémentation)
- US-001 : le profil administrateur est visible sur la page de démonstration (P-004 en a besoin pour importer). La coque contient la navigation, le nom de la personne connectée et un accueil vide titré CP ou DP.
- US-002 : séparateur `;` seulement (YAGNI). Objets importés : clients, projets, lots, collaborateurs, temps.
- US-003 : tri par défaut sur le nom, tant que la dérive n'est pas calculée. Les projets terminés sont affichés.

## Fichiers écrits

1. `sprints/sprint-1-walking_skeleton/sprint-goal.md` : renseigner les dates, une capacité de 18 points / ~55 h, le tableau des stories (3), les risques et une note sur la réduction du périmètre.
2. `sprints/sprint-1-walking_skeleton/sprint-dependencies.md` : retirer les lignes US-004, US-005 et US-021.
3. `board.md` (template `board.md`), plus `daily-notes/2026-12-28.md`, `sprint-review.md` et `sprint-retro.md` (squelettes).
4. `tasks/README.md` : synthèse, sections par US, graphe Mermaid, récapitulatif par couche, tâches transverses, conventions.
5. `tasks/TASK-001.md` à `TASK-027.md` (template `task.md`).
6. `.bmad/sprint-status.yaml` : `metadata` (`sprint_id: sprint-1-walking_skeleton`, dates, objectif, `capacity_points: 18`). US-001 à US-003 passent `ready-for-dev` avec `sprint_id` et une entrée `history` horodatée (`date -u`). Les tâches vont dans `tasks.list` et `tasks.status`, les tâches transverses dans `cross_cutting_tasks`. Rien à archiver (pas de sprint précédent), les 22 autres stories restent en `backlog`.
7. `project-management/workflow-status.yaml` : `implementation.status: in-progress`, `next_command: /bear-gate:check sprint 1`.

Non modifiés (à signaler dans le récapitulatif) : `sprint-2-fiche_projet/sprint-goal.md`, qui devra intégrer US-004, US-005 et US-021, et le champ `Sprint` des fiches de ces trois US.

## Découpage en tâches (~56 h)

### Transverses (cross_cutting_tasks), 12 h
| ID | Type | Tâche | Est. | Dépend de |
|---|---|---|---|---|
| TASK-001 | [OPS] | Spike de compatibilité API Platform 5 / Live Components × PHP 8.6, avec décision de repli vers 8.5 | 1h | - |
| TASK-002 | [OPS] | Squelette Symfony 8.2 avec les modules `src/{Acces,Integration,Projet,Staffing,Shared}`, un Dockerfile multi-stage FrankenPHP non-root et `compose.yaml` (PostgreSQL 17, worker) | 3h | 001 |
| TASK-003 | [OPS] | Outillage qualité : PHPStan max, PHP-CS-Fixer PER-CS 3.0, Deptrac, PHPUnit, Behat, Foundry, Infection | 2h | 002 |
| TASK-004 | [OPS] | CI GitHub Actions : lint, PHPStan, Deptrac, tests sur PostgreSQL, `composer audit`, hadolint, scan d'image, export OpenAPI | 3h | 003 |
| TASK-005 | [OPS] | Déploiement demo sur Railway (web, worker, PostgreSQL, migrations au déploiement) | 2h | 004 |
| TASK-006 | [DOC] | README (prérequis, démarrage Docker, tests) et CHANGELOG initial | 1h | 002 |

### US-001 (5 pts), 12,5 h
| TASK-007 | [DB] | Module Acces : entité Utilisateur/ProfilSimule, migration réversible, fixtures (Camille CP, Dominique DP, admin) | 2h | 002 |
| TASK-008 | [BE] | Port `IdentityProvider` et adaptateur de profil simulé, authenticator, sessions en PostgreSQL, cookie HttpOnly/Secure/SameSite=Lax, invalidation à la déconnexion | 3h | 007 |
| TASK-009 | [BE] | API `POST`/`DELETE /api/v1/session` et `GET /api/v1/moi`, 401 en problem+json, routes de démonstration absentes en prod (404) | 2h | 008 |
| TASK-010 | [FE-WEB] | Page de choix du profil, coque `base.html.twig` (navigation, zone ARIA live, tokens issus de `design/theme.css`), accueils CP et DP minimaux | 3h | 008 |
| TASK-011 | [TEST] | Behat CA-1 à CA-5 (écran et API) | 2h | 009, 010 |
| TASK-012 | [REV] | Revue de la checklist DoD et export OpenAPI | 0,5h | 011 |

### US-002 (8 pts), 22 h
| TASK-013 | [DB] | Entités Source, Import, Anomalie (Integration), Collaborateur, Temps (Staffing), Client, Projet, Lot (Projet), `UNIQUE (source_id, cle_source)`, migration | 3h | 007 |
| TASK-014 | [BE] | Domaine : `LotImport`, `LigneImport`, VO `Jours`, validation par ligne (anomalie « valeur »), TDD unitaire | 3h | 013 |
| TASK-015 | [BE] | Port `SourceAdapter` et `CsvSourceAdapter` (en-têtes attendus, limite de 10 Mo, `;`) | 3h | 014 |
| TASK-016 | [BE] | Handler Messenger `ImporterLot` (transport Doctrine, paquets de 500, fichier supprimé après traitement) | 3h | 015 |
| TASK-017 | [BE] | `ImportVoter` (admin seul), `POST /api/v1/imports` multipart (202, 422), `GET /api/v1/imports/{id}` | 2h | 016 |
| TASK-018 | [FE-WEB] | Écran Imports : dépôt et suivi (statut, nombre de lignes, anomalies) | 3h | 017 |
| TASK-019 | [TEST] | Behat CA-1 à CA-5, parité adaptateur CSV / adaptateur de test (CA-2), import de 1 000 lignes | 3h | 018 |
| TASK-020 | [DOC] | `docs/format-commun.md` (un exemple par type) et jeu fictif CSV (12 projets, dont 3 pour Camille) | 1,5h | 015 |
| TASK-021 | [REV] | Revue DoD et OpenAPI | 0,5h | 019 |

### US-003 (5 pts), 10 h
| TASK-022 | [BE] | `ProjetVoter` (refus par défaut) et extension Doctrine de filtrage par périmètre | 2h | 013, 008 |
| TASK-023 | [BE] | Requête `ListerProjets` avec consommé (somme des jours) et `VoirProjet`, partagées par l'écran et l'API | 2h | 022 |
| TASK-024 | [BE] | API `GET /api/v1/projets` et `/{id}` (403 en problem+json) | 1,5h | 023 |
| TASK-025 | [FE-WEB] | ListeProjets en tableau triable accessible, page `/projets/{id}` minimale (403) | 2h | 023 |
| TASK-026 | [TEST] | Behat CA-1 à CA-5 et premier test de parité écran/API (API-01), profils CP et DP | 2h | 024, 025 |
| TASK-027 | [REV] | Revue DoD, export OpenAPI et démonstration sur demo | 0,5h | 026, 005 |

(Il y a 27 tâches au total, de TASK-001 à TASK-027.)

Récapitulatif par couche : OPS 11h · DB 5h · BE 26,5h · FE-WEB 8h · TEST 7h · DOC 2,5h · REV 1,5h.

## Risques
| Risque | Mitigation |
|---|---|
| Compatibilité PHP 8.6 non confirmée | TASK-001 en premier, repli vers 8.5 documenté dans un ADR |
| ~56 h estimées pour ~55 h disponibles | US-003 en dernier ; si elle glisse, l'objectif est atteint partiellement (import seul) |
| Railway / D2 non décidés (ADR-005 proposé) | GitHub Actions par défaut ; demo en fin de sprint |

## Vérification
- Relire le YAML (`ruby -ryaml -e 'YAML.load_file(".bmad/sprint-status.yaml")'` ou équivalent) : `tasks.total` = longueur de `list` et 3 stories `ready-for-dev`.
- Vérifier que chaque `TASK-*.md` existe et figure dans `tasks/README.md` et dans le YAML.
- Lancer ensuite `/bear-gate:check sprint 1`.
