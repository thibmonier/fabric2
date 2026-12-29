# Backlog Index

> Dernière mise à jour : 2026-12-29. Les statuts sont dans `.bmad/sprint-status.yaml` .

## Résumé global

| Type | Nombre | Points |
|------|--------|--------|
| EPICs | 6 | — |
| User Stories | 38 (35 Must, 3 Should) | 190 |
| Tasks | 0 (créées par `/bear-workflow:start N`) | — |

## EPICs

| ID | Nom | US | Points |
|----|-----|----|--------|
| EPIC-001 | Socle et import (walking skeleton) | 5 | 26 |
| EPIC-002 | Fiche projet | 5 | 28 |
| EPIC-003 | Point hebdomadaire et notes | 5 | 23 |
| EPIC-004 | Accueils et alertes | 5 | 34 |
| EPIC-005 | Design system | 14 | 64 |
| EPIC-006 | IA, fraîcheur et Float | 3 | 12 |

## User Stories

| ID | Titre | Epic | Points | Implements | Sprint prévu |
|----|-------|------|--------|------------|--------------|
| [US-001](./user-stories/US-001-connexion-profil-simule.md) | Connexion par profil simulé et coque d'accueil | EPIC-001 | 5 | FR-019, FR-012 | 1 |
| [US-002](./user-stories/US-002-import-csv-format-commun.md) | Import CSV au format commun (projets et temps) | EPIC-001 | 8 | FR-022 | 1 |
| [US-003](./user-stories/US-003-liste-mes-projets.md) | Liste de mes projets avec consommé, mêmes droits à l'écran et dans l'API | EPIC-001 | 5 | FR-001, FR-019 | 1 |
| [US-004](./user-stories/US-004-correspondance-anomalies.md) | Correspondance des identifiants et traitement des anomalies | EPIC-001 | 5 | FR-020 | 2 |
| [US-005](./user-stories/US-005-rejeu-import.md) | Rejouer un import sans créer de doublon | EPIC-001 | 3 | FR-021 | 2 |
| [US-006](./user-stories/US-006-indicateurs-atterrissage.md) | Vendu, consommé, reste à faire et atterrissage sur la fiche projet | EPIC-002 | 5 | FR-002 | 2 |
| [US-007](./user-stories/US-007-saisie-reste-a-faire.md) | Saisir le reste à faire par lot ou par profil | EPIC-002 | 5 | FR-003 | 2 |
| [US-008](./user-stories/US-008-marges-masquage.md) | Marge vendue et marge à terminaison, avec masquage des coûts individuels | EPIC-002 | 8 | FR-004 | 2 |
| [US-009](./user-stories/US-009-echeancier-facturation.md) | Échéancier et alerte de facturation | EPIC-002 | 5 | FR-005 | 4 |
| [US-010](./user-stories/US-010-staffing-8-semaines.md) | Staffing prévu à 8 semaines par personne et par profil | EPIC-002 | 5 | FR-006 | 4 |
| [US-011](./user-stories/US-011-point-hebdo-prerempli.md) | Point hebdomadaire prérempli par les données importées | EPIC-003 | 5 | FR-007 | 4 |
| [US-012](./user-stories/US-012-cotations-statut-global.md) | Cotations par axe et statut global justifié | EPIC-003 | 5 | FR-008 | 4 |
| [US-013](./user-stories/US-013-confiance-jalon.md) | Confiance dans le prochain jalon et dérive de date | EPIC-003 | 3 | FR-009 | 4 |
| [US-014](./user-stories/US-014-fil-notes.md) | Fil de notes CP / DP avec décisions et actions | EPIC-003 | 5 | FR-010 | 4 |
| [US-015](./user-stories/US-015-arbitrage.md) | Demander un arbitrage et y répondre | EPIC-003 | 5 | FR-011 | 4 |
| [US-016](./user-stories/US-016-moteur-alertes-rouge-automatique.md) | Moteur d'alertes et rouge automatique | EPIC-004 | 8 | FR-016 | 5 |
| [US-017](./user-stories/US-017-accueil-cp-alertes.md) | Accueil du chef de projet : alertes classées et expliquées | EPIC-004 | 8 | FR-012, FR-013, FR-014 | 5 |
| [US-018](./user-stories/US-018-accueil-dp-decisions.md) | Accueil du directeur : décisions à prendre | EPIC-004 | 5 | FR-015 | 5 |
| [US-019](./user-stories/US-019-activite-4-semaines.md) | Activité des 4 semaines suivantes et alertes de staffing | EPIC-004 | 5 | FR-017 | 5 |
| [US-020](./user-stories/US-020-chiffres-bu.md) | Chiffres de pilotage de la BU | EPIC-004 | 8 | FR-018 | 6 |
| [US-021](./user-stories/US-021-themes-clair-sombre.md) | Thème clair par défaut et thème sombre conservé | EPIC-005 | 3 | FR-023 | 2 |
| [US-022](./user-stories/US-022-graphiques-echarts.md) | Graphiques ECharts lisibles avec tableau de données | EPIC-005 | 5 | FR-024 | 4 |
| [US-023](./user-stories/US-023-fraicheur-donnees.md) | Fraîcheur des données par source | EPIC-006 | 2 | FR-031 | 6 |
| [US-024](./user-stories/US-024-connecteur-float-lecture-seule.md) | Connecteur Float en lecture seule | EPIC-006 | 5 | FR-032 | 6 |
| [US-025](./user-stories/US-025-synthese-ia-point-hebdo.md) | Proposition de synthèse IA du point hebdomadaire | EPIC-006 | 5 | FR-030 | 6 |
| [US-026](./user-stories/US-026-maquettes-manquantes.md) | Compléter les maquettes manquantes dans la charte | EPIC-005 | 3 | FR-023 | 3 |
| [US-027](./user-stories/US-027-fondations-front.md) | Fondations du front : polices, CSS par composant, Turbo | EPIC-005 | 5 | FR-023 | 3 |
| [US-028](./user-stories/US-028-barre-laterale.md) | Barre latérale conforme aux maquettes | EPIC-005 | 3 | FR-019, FR-023 | 3 |
| [US-029](./user-stories/US-029-en-tete-menu-utilisateur.md) | En-tête et menu utilisateur | EPIC-005 | 3 | FR-019, FR-023 | 3 |
| [US-030](./user-stories/US-030-composants-charte.md) | Composants de la charte | EPIC-005 | 5 | FR-023 | 3 |
| [US-031](./user-stories/US-031-liste-projets-maquette.md) | Liste des projets conforme à la maquette | EPIC-005 | 8 | FR-001 | 3 |
| [US-032](./user-stories/US-032-fiche-projet-maquette.md) | Fiche projet conforme à la maquette | EPIC-005 | 8 | FR-002, FR-004 | 3 |
| [US-033](./user-stories/US-033-saisie-raf-tableau.md) | Saisie du reste à faire en tableau unique | EPIC-005 | 5 | FR-003 | 3 |
| [US-034](./user-stories/US-034-historique-lot-frame.md) | Historique du reste à faire par lot | EPIC-005 | 3 | FR-003 | 3 |
| [US-035](./user-stories/US-035-accueils-cp-dp.md) | Accueils chef de projet et directeur conformes aux maquettes | EPIC-005 | 5 | FR-012, FR-015 | 3 |
| [US-036](./user-stories/US-036-ecrans-annexes.md) | Connexion, accueil administrateur, imports et correspondances dans la charte | EPIC-005 | 5 | FR-020, FR-022 | 3 |
| [US-037](./user-stories/US-037-mon-compte.md) | Mon compte | EPIC-005 | 3 | FR-019 | 3 |
| [US-038](./user-stories/US-038-ecarts-demo-sprint-3.md) | Corriger les écarts de la démonstration du sprint 3 | EPIC-005 | 3 | FR-023 | 4 |

## Sprint actuel

Sprint 4 « Suivi hebdomadaire » (`sprint-4-suivi_hebdo`, 2026-12-29 → 2027-01-08), 9 stories, 41 points. Sprints 1 à 3 clôturés (18, 29 et 56 points).
