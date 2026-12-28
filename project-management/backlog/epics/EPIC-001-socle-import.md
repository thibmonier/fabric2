# EPIC-001: Socle et import (walking skeleton)

## Description (valeur métier)

Mettre en place l'application, les profils et la chaîne d'import commune : sans elle, aucun chiffre n'est fiable ni traçable.

**Exigences couvertes** : FR-001, FR-012, FR-019, FR-020, FR-021, FR-022

## Stories associées

| ID | Titre | Points | Priorité | Dépend de |
|----|-------|--------|----------|-----------|
| US-001 | Connexion par profil simulé et coque d'accueil | 5 | Must | — |
| US-002 | Import CSV au format commun (projets et temps) | 8 | Must | US-001 |
| US-003 | Liste de mes projets avec consommé, mêmes droits à l'écran et dans l'API | 5 | Must | US-002 |
| US-004 | Correspondance des identifiants et traitement des anomalies | 5 | Must | US-002 |
| US-005 | Rejouer un import sans créer de doublon | 3 | Must | US-002 |

**Total** : 5 stories, 26 points.

## Dépendances

- **Prérequis** : aucun
- **Epics dépendants** : EPIC-002, EPIC-003, EPIC-004, EPIC-006

## Minimum Marketable Feature (MMF)

Stories de cet epic incluses dans le MMF du prototype (chaîne import → atterrissage → alerte → accueil) : US-001, US-002, US-003, US-004, US-005.

## Estimation

- **Taille** : L
- **Sprints prévus** : sprint 1

_Le statut de l'epic est calculé depuis `.bmad/sprint-status.yaml`._
