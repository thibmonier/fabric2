# EPIC-005: Design system

## Description (valeur métier)

Thèmes, graphiques et composants accessibles, communs à tous les écrans (WCAG 2.2 AA), fidèles aux maquettes (`design/maquettes/`).

**Exigences couvertes** : FR-023, FR-024

## Stories associées

| ID | Titre | Points | Priorité | Dépend de |
|----|-------|--------|----------|-----------|
| US-021 | Thème clair par défaut et thème sombre conservé | 3 | Must | US-001 |
| US-022 | Graphiques ECharts lisibles avec tableau de données | 5 | Must | US-021 |
| US-026 | Compléter les maquettes manquantes dans la charte | 3 | Must | - |
| US-027 | Fondations du front : polices, CSS par composant, Turbo | 5 | Must | - |
| US-028 | Barre latérale conforme aux maquettes | 3 | Must | US-027 |
| US-029 | En-tête et menu utilisateur | 3 | Must | US-026, US-027 |
| US-030 | Composants de la charte | 5 | Must | US-027 |
| US-031 | Liste des projets conforme à la maquette | 8 | Must | US-029, US-030 |
| US-032 | Fiche projet conforme à la maquette | 8 | Must | US-026, US-030 |
| US-033 | Saisie du reste à faire en tableau unique | 5 | Must | US-032 |
| US-034 | Historique du reste à faire par lot | 3 | Must | US-033 |
| US-035 | Accueils chef de projet et directeur conformes aux maquettes | 5 | Must | US-030 |
| US-036 | Connexion, accueil administrateur, imports et correspondances dans la charte | 5 | Must | US-026, US-030 |
| US-037 | Mon compte | 3 | Must | US-026, US-029 |
| US-038 | Corriger les écarts de la démonstration du sprint 3 | 3 | Must | - |

**Total** : 15 stories, 67 points.

## Dépendances

- **Prérequis** : EPIC-001 (US-001)
- **Epics dépendants** : EPIC-004

## Minimum Marketable Feature (MMF)

Aucune story de cet epic dans le MMF ; l'epic complète le prototype une fois le MMF livré.

## Estimation

- **Taille** : L
- **Sprints prévus** : sprint 2, sprint 3 (alignement sur les maquettes), US-022 au sprint 4

_Le statut de l'epic est calculé depuis `.bmad/sprint-status.yaml`._
