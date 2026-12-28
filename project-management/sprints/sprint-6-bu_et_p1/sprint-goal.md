# Sprint 6 — bu et p1

## Objectif du sprint

Le directeur suit les chiffres de la BU et les tests non bloquants (Float lecture seule, synthèse IA, fraîcheur) sont démontrés.

## Informations

| Champ | Valeur |
|-------|--------|
| Durée | 2 semaines |
| Dates | à fixer par `/bear-workflow:start 6` |
| Capacité | 30 points (hypothèse ; temps disponible par semaine inconnu, à recalibrer après le sprint 1) |
| Engagement | 20 points, 4 stories |
| Statut | prévisionnel tant que le sprint n'est pas démarré |

## Cérémonies

| Cérémonie | Format (une personne) |
|-----------|-----------------------|
| Planification | 1 h au démarrage : `/bear-workflow:start 6`, décomposition en tâches |
| Point quotidien | 5 min écrites : fait, à faire, blocages |
| Affinage | 30 min en milieu de sprint sur le sprint suivant |
| Revue | démonstration sur l'environnement demo, `/bear-workflow:review` |
| Rétrospective | format Starfish, `/bear-workflow:retro 6` |

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Implements |
|-------|----|-------|--------|------------|
| 1 | US-020 | Chiffres de pilotage de la BU | 8 | FR-018 |
| 2 | US-023 | Fraîcheur des données par source | 2 | FR-031 |
| 3 | US-024 | Connecteur Float en lecture seule | 5 | FR-032 |
| 4 | US-025 | Proposition de synthèse IA du point hebdomadaire | 5 | FR-030 |

## Graphe de dépendances

```mermaid
graph LR
    US020[US-020 8 pts]
    US023[US-023 2 pts]
    US024[US-024 5 pts]
    US025[US-025 5 pts]
    US008[US-008 sprint précédent] -.-> US020
    US019[US-019 sprint précédent] -.-> US020
    US002[US-002 sprint précédent] -.-> US023
    US002[US-002 sprint précédent] -.-> US024
    US004[US-004 sprint précédent] -.-> US024
    US011[US-011 sprint précédent] -.-> US025
```

## Incrément livrable

Le directeur suit les chiffres de la BU et les tests non bloquants (Float lecture seule, synthèse IA, fraîcheur) sont démontrés. Déployé sur l'environnement demo (Railway, données fictives), CI verte, contrat OpenAPI exporté.

## Rétrospective (Starfish)

> Directive : chacun a fait de son mieux avec ce qu'il savait au moment des faits.

| Continuer | Commencer | Arrêter | Plus de | Moins de |
|-----------|-----------|---------|---------|----------|
| | | | | |

Mesurer aussi le temps passé par story : il sert à répondre à PT-08 (estimation du lot 1).
