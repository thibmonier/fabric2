# Sprint 2 — fiche projet

## Objectif du sprint

Le chef de projet lit sur la fiche l'atterrissage, les marges, l'échéancier et le staffing de son projet, et actualise son reste à faire.

## Informations

| Champ | Valeur |
|-------|--------|
| Durée | 2 semaines |
| Dates | à fixer par `/bear-workflow:start 2` |
| Capacité | 30 points (hypothèse ; temps disponible par semaine inconnu, à recalibrer après le sprint 1) |
| Engagement | 28 points, 5 stories |
| Statut | prévisionnel tant que le sprint n'est pas démarré |

## Cérémonies

| Cérémonie | Format (une personne) |
|-----------|-----------------------|
| Planification | 1 h au démarrage : `/bear-workflow:start 2`, décomposition en tâches |
| Point quotidien | 5 min écrites : fait, à faire, blocages |
| Affinage | 30 min en milieu de sprint sur le sprint suivant |
| Revue | démonstration sur l'environnement demo, `/bear-workflow:review` |
| Rétrospective | format Starfish, `/bear-workflow:retro 2` |

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Implements |
|-------|----|-------|--------|------------|
| 1 | US-006 | Vendu, consommé, reste à faire et atterrissage sur la fiche projet | 5 | FR-002 |
| 2 | US-007 | Saisir le reste à faire par lot ou par profil | 5 | FR-003 |
| 3 | US-008 | Marge vendue et marge à terminaison, avec masquage des coûts individuels | 8 | FR-004 |
| 4 | US-009 | Échéancier et alerte de facturation | 5 | FR-005 |
| 5 | US-010 | Staffing prévu à 8 semaines par personne et par profil | 5 | FR-006 |

## Graphe de dépendances

```mermaid
graph LR
    US006[US-006 5 pts]
    US007[US-007 5 pts]
    US008[US-008 8 pts]
    US009[US-009 5 pts]
    US010[US-010 5 pts]
    US003[US-003 sprint précédent] -.-> US006
    US006 --> US007
    US006 --> US008
    US003[US-003 sprint précédent] -.-> US009
    US002[US-002 sprint précédent] -.-> US010
```

## Incrément livrable

Le chef de projet lit sur la fiche l'atterrissage, les marges, l'échéancier et le staffing de son projet, et actualise son reste à faire. Déployé sur l'environnement demo (Railway, données fictives), CI verte, contrat OpenAPI exporté.

## Rétrospective (Starfish)

> Directive : chacun a fait de son mieux avec ce qu'il savait au moment des faits.

| Continuer | Commencer | Arrêter | Plus de | Moins de |
|-----------|-----------|---------|---------|----------|
| | | | | |

Mesurer aussi le temps passé par story : il sert à répondre à PT-08 (estimation du lot 1).
