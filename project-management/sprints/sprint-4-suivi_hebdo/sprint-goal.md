# Sprint 4 — suivi hebdo

## Objectif du sprint

Le chef de projet remplit son point hebdomadaire prérempli en moins de 10 minutes, tient son fil de notes et demande un arbitrage.

## Informations

| Champ | Valeur |
|-------|--------|
| Durée | 2 semaines |
| Dates | à fixer par `/bear-workflow:start 4` |
| Capacité | 30 points (hypothèse ; temps disponible par semaine inconnu, à recalibrer après le sprint 1) |
| Engagement | 28 points, 6 stories |
| Statut | prévisionnel tant que le sprint n'est pas démarré |

## Cérémonies

| Cérémonie | Format (une personne) |
|-----------|-----------------------|
| Planification | 1 h au démarrage : `/bear-workflow:start 4`, décomposition en tâches |
| Point quotidien | 5 min écrites : fait, à faire, blocages |
| Affinage | 30 min en milieu de sprint sur le sprint suivant |
| Revue | démonstration sur l'environnement demo, `/bear-workflow:review` |
| Rétrospective | format Starfish, `/bear-workflow:retro 4` |

> Décalé d'un sprint le 2026-12-28 : le sprint 3 est consacré à l'alignement des écrans sur les maquettes. US-009 et US-010 (reportées du sprint 2) et le débordement éventuel du sprint 3 sont à intégrer à la planification (`/bear-workflow:start 4`).

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Implements |
|-------|----|-------|--------|------------|
| 1 | US-011 | Point hebdomadaire prérempli par les données importées | 5 | FR-007 |
| 2 | US-012 | Cotations par axe et statut global justifié | 5 | FR-008 |
| 3 | US-013 | Confiance dans le prochain jalon et dérive de date | 3 | FR-009 |
| 4 | US-014 | Fil de notes CP / DP avec décisions et actions | 5 | FR-010 |
| 5 | US-015 | Demander un arbitrage et y répondre | 5 | FR-011 |
| 6 | US-022 | Graphiques ECharts lisibles avec tableau de données | 5 | FR-024 |

## Graphe de dépendances

```mermaid
graph LR
    US011[US-011 5 pts]
    US012[US-012 5 pts]
    US013[US-013 3 pts]
    US014[US-014 5 pts]
    US015[US-015 5 pts]
    US022[US-022 5 pts]
    US006[US-006 sprint précédent] -.-> US011
    US011 --> US012
    US011 --> US013
    US003[US-003 sprint précédent] -.-> US014
    US003[US-003 sprint précédent] -.-> US015
    US021[US-021 sprint précédent] -.-> US022
```

## Incrément livrable

Le chef de projet remplit son point hebdomadaire prérempli en moins de 10 minutes, tient son fil de notes et demande un arbitrage. Déployé sur l'environnement demo (Railway, données fictives), CI verte, contrat OpenAPI exporté.

## Rétrospective (Starfish)

> Directive : chacun a fait de son mieux avec ce qu'il savait au moment des faits.

| Continuer | Commencer | Arrêter | Plus de | Moins de |
|-----------|-----------|---------|---------|----------|
| | | | | |

Mesurer aussi le temps passé par story : il sert à répondre à PT-08 (estimation du lot 1).
