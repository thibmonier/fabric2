# EPIC-002: Fiche projet

## Description (valeur métier)

Donner au CP et au DP les chiffres d'un projet (atterrissage, marges, échéancier, staffing) calculés par une formule unique.

**Exigences couvertes** : FR-002, FR-003, FR-004, FR-005, FR-006

## Stories associées

| ID | Titre | Points | Priorité | Dépend de |
|----|-------|--------|----------|-----------|
| US-006 | Vendu, consommé, reste à faire et atterrissage sur la fiche projet | 5 | Must | US-003 |
| US-007 | Saisir le reste à faire par lot ou par profil | 5 | Must | US-006 |
| US-008 | Marge vendue et marge à terminaison, avec masquage des coûts individuels | 8 | Must | US-006 |
| US-009 | Échéancier et alerte de facturation | 5 | Must | US-003 |
| US-010 | Staffing prévu à 8 semaines par personne et par profil | 5 | Must | US-002 |

**Total** : 5 stories, 28 points.

## Dépendances

- **Prérequis** : EPIC-001
- **Epics dépendants** : EPIC-003, EPIC-004

## Minimum Marketable Feature (MMF)

Stories de cet epic incluses dans le MMF du prototype (chaîne import → atterrissage → alerte → accueil) : US-006, US-007.

## Estimation

- **Taille** : L
- **Sprints prévus** : sprint 2

_Le statut de l'epic est calculé depuis `.bmad/sprint-status.yaml`._
