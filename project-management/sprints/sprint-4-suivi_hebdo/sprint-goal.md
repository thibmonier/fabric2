# Sprint 4 — suivi hebdomadaire

## Objectif du sprint

> Le chef de projet remplit son point hebdomadaire prérempli, tient son fil de notes et demande un arbitrage ; l'échéancier, le staffing et les graphiques complètent la fiche projet ; les écarts de la démonstration du sprint 3 sont corrigés.

## Informations

| Champ | Valeur |
|-------|--------|
| Dates | 2026-12-29 → 2027-01-08 (8 jours ouvrés, 1er janvier férié) |
| Capacité | 40 points (vélocité constatée : 18, 29 puis 56 points) |
| Engagement | 41 points, 9 stories, 68 tâches, 118 h estimées |
| Décision du PO | 2026-12-29 : tout le périmètre candidat ; ce qui déborde passe en tête du sprint 5 |

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Epic |
|-------|----|-------|--------|------|
| 1 | US-038 | Corriger les écarts de la démonstration du sprint 3 | 3 | EPIC-005 |
| 2 | US-009 | Échéancier et alerte de facturation | 5 | EPIC-002 |
| 3 | US-010 | Staffing prévu à 8 semaines par personne et par profil | 5 | EPIC-002 |
| 4 | US-011 | Point hebdomadaire prérempli par les données importées | 5 | EPIC-003 |
| 5 | US-012 | Cotations par axe et statut global justifié | 5 | EPIC-003 |
| 6 | US-013 | Confiance dans le prochain jalon et dérive de date | 3 | EPIC-003 |
| 7 | US-014 | Fil de notes CP / DP avec décisions et actions | 5 | EPIC-003 |
| 8 | US-015 | Demander un arbitrage et y répondre | 5 | EPIC-003 |
| 9 | US-022 | Graphiques ECharts lisibles avec tableau de données | 5 | EPIC-005 |

Tâches transverses (actions des rétrospectives) : TASK-125 (worktrees depuis la branche du sprint), TASK-126 (aperçu HTTP partagé), TASK-127 (phrases Behat par écran), TASK-128 (`Tools/verifier-avant-push.sh` exécutable, assets compris).

## Maquettes

- Existantes : `echeancier-projet`, `staffing-projet`, `point-hebdomadaire` (clair), `fiche-projet-sombre-graphiques-sombres`, en clair et en sombre sauf mention.
- **À produire dans la charte et à faire valider par le PO** avant l'intégration : point hebdomadaire sombre et mobile (TASK-152), fil de notes avec saisie, recherche et filtre (TASK-171), demande d'arbitrage et réponse du DP (TASK-178).

## Réponses par défaut aux questions ouvertes (à confirmer par le PO avant chaque story)

- **US-009** : échéances importées au format commun ; alerte affichée sur la fiche avant le moteur d'alertes.
- **US-010** : affectations importées par CSV au format commun ; pas de comparaison au reste à faire.
- **US-011** : reprise du reste à faire et de la note de la semaine précédente ; point modifiable jusqu'à la semaine suivante.
- **US-012** : échelle vert, orange, rouge ; tendance saisie ; seuil « consommé > budget révisé » évalué directement en attendant US-016.
- **US-013** : le CP modifie la date du jalon ; pas d'alerte de confiance (moteur d'alertes au sprint 5).
- **US-014** : une note n'est plus modifiable après publication ; une action a un responsable et une échéance facultative.
- **US-015** : notification du DP sur son accueil seulement ; le CP peut retirer une demande non tranchée.
- **US-022** : premier graphique : tendance du consommé et de l'atterrissage ; palette des maquettes.

## Risques

| Risque | Mitigation |
|--------|------------|
| 41 points pour 40 de capacité, 118 h | Ordre strict ; US-022 puis US-015 débordent en premier vers le sprint 5 |
| 3 maquettes à produire et valider | Produites en premier ; validation demandée dès leur publication |
| US-011 pivot de US-012 et US-013 | Même lane pour les trois stories |
| US-038 CA-2 (correspondances en liste) repose sur les anomalies de US-004 | Écart admis consigné dans la fiche si la liste ne tient pas |
| Réponses par défaut aux questions ouvertes | À infirmer par le PO avant l'implémentation de chaque story |
| D5 (seuil de masquage, finance) toujours ouverte | Hors sprint |

## Cérémonies

| Cérémonie | Format (une personne) |
|-----------|-----------------------|
| Planification | `/bear-workflow:start 4`, décomposition en tâches (fait le 2026-12-29) |
| Point quotidien | 5 min écrites dans `daily-notes/` |
| Revue | démonstration dans le navigateur sur demo (TASK-192), `/bear-workflow:review 4` |
| Rétrospective | Starfish, `/bear-workflow:retro 4`, puis `--close` |

## Incrément livrable

Déployé sur demo (Railway, données fictives), CI verte, contrat OpenAPI exporté, écrans comparés aux maquettes en clair et en sombre.
