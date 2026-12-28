# Sprint 1 — walking skeleton

## Objectif du sprint

Un administrateur importe un CSV fictif et un chef de projet voit, avec ses seuls droits, la liste de ses projets et leur consommé, à l'écran comme dans l'API, sur l'environnement demo.

## Informations

| Champ | Valeur |
|-------|--------|
| Durée | 2 semaines |
| Dates | 2026-12-28 → 2027-01-08 (9 jours ouvrés, 1er janvier férié) |
| Capacité | 18 points, ~55 h (une personne à temps plein, focus 80 %) ; à recalibrer après le sprint 1 |
| Engagement | 18 points, 3 stories, 27 tâches, 56,5 h estimées |
| Démarré le | 2026-12-28 (`/bear-workflow:start 1`) |

## Cérémonies

| Cérémonie | Format (une personne) |
|-----------|-----------------------|
| Planification | 1 h au démarrage : `/bear-workflow:start 1`, décomposition en tâches |
| Point quotidien | 5 min écrites : fait, à faire, blocages |
| Affinage | 30 min en milieu de sprint sur le sprint suivant |
| Revue | démonstration sur l'environnement demo, `/bear-workflow:review` |
| Rétrospective | format Starfish, `/bear-workflow:retro 1` |

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Implements |
|-------|----|-------|--------|------------|
| 1 | US-001 | Connexion par profil simulé et coque d'accueil | 5 | FR-019, FR-012 |
| 2 | US-002 | Import CSV au format commun (projets et temps) | 8 | FR-022 |
| 3 | US-003 | Liste de mes projets avec consommé, mêmes droits à l'écran et dans l'API | 5 | FR-001, FR-019 |

## Graphe de dépendances

```mermaid
graph LR
    US001[US-001 5 pts]
    US002[US-002 8 pts]
    US003[US-003 5 pts]
    US001 --> US002
    US002 --> US003
```

## Réduction du périmètre

Le prévisionnel comptait 29 points (6 stories, ~120 h). La capacité réelle est d'environ 55 h : US-004 (5), US-005 (3) et US-021 (3) retournent au backlog et passent en tête du sprint 2. L'objectif du sprint n'en dépend pas.

## Décisions de planning (questions « Conversation »)

- US-001 : profil administrateur visible sur la page de démonstration ; coque = navigation, nom connecté, accueil CP ou DP titré.
- US-002 : séparateur `;` seulement ; objets importés : clients, projets, lots, collaborateurs, temps.
- US-003 : tri par nom tant que la dérive n'existe pas ; projets terminés affichés.

## Risques identifiés

| Risque | Probabilité | Impact | Mitigation |
|--------|-------------|--------|------------|
| API Platform 5 / Live Components incompatibles PHP 8.6 | Moyenne | Fort | TASK-001 en premier, repli PHP 8.5 |
| Estimation (56,5 h) au niveau de la capacité (~55 h) | Forte | Moyen | US-003 en dernier ; objectif partiel (import seul) si glissement |
| Hébergement non tranché (ADR-005 proposé) | Moyenne | Moyen | GitHub Actions + Railway par défaut, demo en fin de sprint |

## Tâches

Voir [tasks/README.md](./tasks/README.md) et [board.md](./board.md).

## Incrément livrable

Un administrateur importe un CSV fictif et un chef de projet voit, avec ses seuls droits, la liste de ses projets et leur consommé, à l'écran comme dans l'API, sur l'environnement demo. Déployé sur l'environnement demo (Railway, données fictives), CI verte, contrat OpenAPI exporté.

## Rétrospective (Starfish)

> Directive : chacun a fait de son mieux avec ce qu'il savait au moment des faits.

| Continuer | Commencer | Arrêter | Plus de | Moins de |
|-----------|-----------|---------|---------|----------|
| | | | | |

Mesurer aussi le temps passé par story : il sert à répondre à PT-08 (estimation du lot 1).
