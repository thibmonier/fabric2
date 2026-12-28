# EPIC-004: Accueils et alertes

## Description (valeur métier)

Montrer d'abord ce qui demande une action : alertes expliquées pour le CP, décisions et chiffres BU pour le DP.

**Exigences couvertes** : FR-012, FR-013, FR-014, FR-015, FR-016, FR-017, FR-018

## Stories associées

| ID | Titre | Points | Priorité | Dépend de |
|----|-------|--------|----------|-----------|
| US-016 | Moteur d'alertes et rouge automatique | 8 | Must | US-006, US-012 |
| US-017 | Accueil du chef de projet : alertes classées et expliquées | 8 | Must | US-016, US-001 |
| US-018 | Accueil du directeur : décisions à prendre | 5 | Must | US-016, US-015 |
| US-019 | Activité des 4 semaines suivantes et alertes de staffing | 5 | Must | US-010, US-022 |
| US-020 | Chiffres de pilotage de la BU | 8 | Must | US-008, US-019 |

**Total** : 5 stories, 34 points.

## Dépendances

- **Prérequis** : EPIC-002, EPIC-003, EPIC-005
- **Epics dépendants** : aucun

## Minimum Marketable Feature (MMF)

Stories de cet epic incluses dans le MMF du prototype (chaîne import → atterrissage → alerte → accueil) : US-016, US-017.

## Estimation

- **Taille** : XL
- **Sprints prévus** : sprint 5, sprint 6

_Le statut de l'epic est calculé depuis `.bmad/sprint-status.yaml`._
