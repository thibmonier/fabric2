# Sprint 2 — socle fiabilisé et fiche projet

## Objectif du sprint

L'import est fiable (correspondances, rejeu sans doublon) et le chef de projet lit sur la fiche l'atterrissage et les marges de son projet, et actualise son reste à faire, sur demo.

## Informations

| Champ | Valeur |
|-------|--------|
| Durée | 2 semaines |
| Dates | 2026-12-29 → 2027-01-08 (8 jours ouvrés, 1er janvier férié) |
| Capacité | ~30 points (rythme réel des agents au sprint 1 : 18 points livrés en une journée) |
| Engagement | 29 points, 6 stories, 40 tâches, 83 h estimées |
| Démarré le | 2026-12-28 (`/bear-workflow:start 2`) |

## Cérémonies

| Cérémonie | Format (une personne) |
|-----------|-----------------------|
| Planification | `/bear-workflow:start 2`, décomposition en tâches |
| Point quotidien | 5 min écrites : fait, à faire, blocages |
| Affinage | 30 min en milieu de sprint sur le sprint 3 |
| Revue | démonstration sur l'environnement demo, `/bear-workflow:review 2` |
| Rétrospective | format Starfish, `/bear-workflow:retro 2` |

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Implements |
|-------|----|-------|--------|------------|
| 1 | US-004 | Correspondance des identifiants et traitement des anomalies | 5 | FR-020 |
| 2 | US-005 | Rejouer un import sans créer de doublon | 3 | FR-021 |
| 3 | US-021 | Thème clair par défaut et thème sombre conservé | 3 | FR-023 |
| 4 | US-006 | Vendu, consommé, reste à faire et atterrissage sur la fiche projet | 5 | FR-002 |
| 5 | US-007 | Saisir le reste à faire par lot ou par profil | 5 | FR-003 |
| 6 | US-008 | Marge vendue et marge à terminaison, avec masquage des coûts individuels | 8 | FR-004 |

## Graphe de dépendances

```mermaid
graph LR
    US004[US-004 5 pts]
    US005[US-005 3 pts]
    US021[US-021 3 pts]
    US006[US-006 5 pts]
    US007[US-007 5 pts]
    US008[US-008 8 pts]
    US002[US-002 sprint 1] -.-> US004
    US004 --> US005
    US001[US-001 sprint 1] -.-> US021
    US003[US-003 sprint 1] -.-> US006
    US006 --> US007
    US006 --> US008
```

US-005 dépend formellement de US-002 seulement, mais elle modifie le même `ImporterLot` que US-004 : elles sont faites en séquence par le même worker.

## Réduction et report

Prévisionnel : 28 points (US-006 à US-010). Les 3 stories reportées du sprint 1 (US-004, US-005, US-021, 11 points) passent en tête ; US-009 (échéancier) et US-010 (staffing) sont reportées au sprint 3.

## Actions de la rétrospective du sprint 1

| # | Action | Suite donnée |
|---|--------|--------------|
| 1 | Déployer demo et faire la démo | Faite le 2026-12-28 (PR #2, #3). Stockage `var/imports` partagé : raccourci accepté pour demo, à traiter avant la prod |
| 2 | Rouge d'abord pour les workers | TASK-029 |
| 3 | Vérification avant push (`.env.test`, `KERNEL_CLASS`) | TASK-028 |
| 4 | Mesurer le temps réel par story | TASK-030 |
| 5 | Retirer CodeRabbit | Faite (accès retiré dans GitHub) |

## Risques identifiés

| Risque | Probabilité | Impact | Mitigation |
|--------|-------------|--------|------------|
| US-004 et US-005 modifient toutes deux `ImporterLot` | Forte | Moyen | même worker, en séquence |
| Formules et seuils du CDC §10 non validés par la finance | Moyenne | Moyen | formules isolées et recalculables (ADR-003) ; seuil d'écart de marge paramétré |
| Live Components pas encore installés | Faible | Faible | compatibilité validée au spike TASK-001 ; installation dans TASK-058 |
| Fuite d'un coût individuel par différence | Moyenne | Fort | tests de déduction dédiés (TASK-063), écran et API |

## Tâches

Voir [tasks/README.md](./tasks/README.md) et [board.md](./board.md).

## Incrément livrable

Correspondances et rejeu d'import, thème sombre, fiche projet avec atterrissage, dérive, marges masquées si nécessaire et saisie du reste à faire. Déployé sur demo (Railway) à chaque merge sur `main`, CI verte, contrat OpenAPI exporté.
