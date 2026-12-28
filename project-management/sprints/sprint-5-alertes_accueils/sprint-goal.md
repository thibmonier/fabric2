# Sprint 5 — alertes accueils

## Objectif du sprint

Chaque profil arrive sur un accueil qui montre ses alertes expliquées ou ses décisions à prendre, avec le rouge automatique.

## Informations

| Champ | Valeur |
|-------|--------|
| Durée | 2 semaines |
| Dates | à fixer par `/bear-workflow:start 5` |
| Capacité | 30 points (hypothèse ; temps disponible par semaine inconnu, à recalibrer après le sprint 1) |
| Engagement | 26 points, 4 stories |
| Statut | prévisionnel tant que le sprint n'est pas démarré |

## Cérémonies

| Cérémonie | Format (une personne) |
|-----------|-----------------------|
| Planification | 1 h au démarrage : `/bear-workflow:start 5`, décomposition en tâches |
| Point quotidien | 5 min écrites : fait, à faire, blocages |
| Affinage | 30 min en milieu de sprint sur le sprint suivant |
| Revue | démonstration sur l'environnement demo, `/bear-workflow:review` |
| Rétrospective | format Starfish, `/bear-workflow:retro 5` |

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Implements |
|-------|----|-------|--------|------------|
| 1 | US-016 | Moteur d'alertes et rouge automatique | 8 | FR-016 |
| 2 | US-017 | Accueil du chef de projet : alertes classées et expliquées | 8 | FR-012, FR-013, FR-014 |
| 3 | US-018 | Accueil du directeur : décisions à prendre | 5 | FR-015 |
| 4 | US-019 | Activité des 4 semaines suivantes et alertes de staffing | 5 | FR-017 |

## Graphe de dépendances

```mermaid
graph LR
    US016[US-016 8 pts]
    US017[US-017 8 pts]
    US018[US-018 5 pts]
    US019[US-019 5 pts]
    US006[US-006 sprint précédent] -.-> US016
    US012[US-012 sprint précédent] -.-> US016
    US016 --> US017
    US001[US-001 sprint précédent] -.-> US017
    US016 --> US018
    US015[US-015 sprint précédent] -.-> US018
    US010[US-010 sprint précédent] -.-> US019
    US022[US-022 sprint précédent] -.-> US019
```

## Incrément livrable

Chaque profil arrive sur un accueil qui montre ses alertes expliquées ou ses décisions à prendre, avec le rouge automatique. Déployé sur l'environnement demo (Railway, données fictives), CI verte, contrat OpenAPI exporté.

## Rétrospective (Starfish)

> Directive : chacun a fait de son mieux avec ce qu'il savait au moment des faits.

| Continuer | Commencer | Arrêter | Plus de | Moins de |
|-----------|-----------|---------|---------|----------|
| | | | | |

Mesurer aussi le temps passé par story : il sert à répondre à PT-08 (estimation du lot 1).
