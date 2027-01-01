# Tâches — Sprint 8 (Alertes et dashboards)

> Statuts suivis dans `.bmad/sprint-status.yaml` (`to-do | in-progress | done | blocked`), jamais ici.

## Synthèse

| US | Titre | Points | Tâches | Heures |
|----|-------|--------|--------|--------|
| US-051 | Corriger les écarts de la démonstration du sprint 7 | 3 | 8 | 16,5h |
| US-052 | Sonde : distinguer un refus de facturation | 1 | 3 | 4h |
| US-053 | Constats mineurs des audits du sprint 7 | 2 | 9 | 19,5h |
| US-043 | Confronter Float et l'IA à la réalité de demo | 3 | 1 | 1h |
| US-054 | Accuser réception d'une alerte ou la reporter | 3 | 10 | 29h |
| US-055 | Accueil utile quand rien n'est en alerte | 2 | 6 | 14,5h |
| US-056 | Surveiller le mécanisme d'alerte | 2 | 8 | 18,5h |
| US-057 | Dashboard Projets du directeur | 5 | 12 | 38,5h |
| US-058 | Filtres sur chaque dashboard | 3 | 7 | 21,5h |
| US-059 | Accueil du directeur construit à partir des dashboards | 2 | 5 | 13h |
| US-060 | Suivre au plus trois risques majeurs | 5 | 11 | 34,5h |
| US-061 | Confronter le staffing prévu et le reste à faire | 3 | 7 | 19,5h |
| US-062 | Détail des temps par personne, profil, lot et semaine | 3 | 8 | 24,5h |
| - | Tâches transverses | - | 8 | 24h |
| **Total** | | **37** | **103** | **278,5h** |

## US-051 : Corriger les écarts de la démonstration du sprint 7 (Epic EPIC-005, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-397 | [BE] | Chiffres de la BU le 1er du mois : dernier mois avec des temps | 4h | - |
| TASK-398 | [BE] | « À traiter » et tableau des profils sur la même fenêtre nommée | 3h | - |
| TASK-399 | [FE-WEB] | Jours entiers dans la liste des projets | 1,5h | - |
| TASK-400 | [FE-WEB] | Poids des clients : barres à l'échelle de 100 % | 1,5h | - |
| TASK-401 | [FE-WEB] | Texte de masquage limité aux lignes de coût | 1,5h | - |
| TASK-402 | [FE-WEB] | Entrée « Staffing » sans projet consulté vers le premier projet du chef de projet | 2h | TASK-378 |
| TASK-403 | [TEST] | Behat des écarts de la démonstration du sprint 7 | 2h | TASK-397, TASK-398, TASK-399, TASK-400, TASK-401, TASK-402 |
| TASK-404 | [REV] | Revue DoD, captures à 1 470 px et 375 px (US-051) | 1h | TASK-403, TASK-378 |

**Total estimé** : 16,5h

## US-052 : Sonde : distinguer un refus de facturation (Epic EPIC-006, 1 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-384 | [BE] | État de sonde « refusé : facturation » | 2h | - |
| TASK-385 | [TEST] | Non-régression de la sonde : états et absence de secret | 1,5h | TASK-384 |
| TASK-386 | [REV] | Revue DoD US-052 | 0,5h | TASK-385 |

**Total estimé** : 4h

## US-053 : Constats mineurs des audits du sprint 7 (Epic EPIC-004, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-388 | [BE] | Quatre lectures de seuils à l'horloge injectée (fin de `now()`) | 3h | - |
| TASK-389 | [BE] | Plafond de besoins par projet et ligne de `Marge.php` à 120 caractères | 2h | - |
| TASK-390 | [FE-WEB] | Écran Imports : confirmation et état « en cours » du lancement Float | 3h | TASK-378 |
| TASK-391 | [FE-WEB] | Libellés d'intercontrat alignés avec leur fenêtre | 1,5h | - |
| TASK-392 | [UX] | Maquette de l'en-tête de la coque à 375 px | 1,5h | - |
| TASK-393 | [FE-WEB] | En-tête de la coque replié à 375 px | 3h | TASK-392 |
| TASK-394 | [FE-WEB] | Finance : « Aucune donnée à afficher » pour l'administrateur et jeu fictif à plus de 4 clients | 2,5h | - |
| TASK-395 | [TEST] | Behat et intégration des constats mineurs | 2h | TASK-388, TASK-389, TASK-390, TASK-391, TASK-393, TASK-394 |
| TASK-396 | [REV] | Revue DoD et fidélité US-053 | 1h | TASK-395, TASK-378 |

**Total estimé** : 19,5h

## US-043 : Confronter Float et l'IA à la réalité de demo (Epic EPIC-006, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-387 | [DOC] | Consigner l'essai réel Anthropic réussi sur demo | 1h | TASK-384 |

**Total estimé** : 1h

## US-054 : Accuser réception d'une alerte ou la reporter (Epic EPIC-004, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-413 | [UX] | Maquettes « Accuser réception » et « Reporter » des alertes | 4h | - |
| TASK-414 | [DB] | Colonnes d'accusé de réception et de report sur alerte (migration lane B) | 2h | TASK-405 |
| TASK-415 | [BE] | Domaine : accuser, reporter, lever le report | 4h | TASK-414 |
| TASK-416 | [BE] | Commandes AccuserAlerte et ReporterAlerte, droit du chef de projet | 3,5h | TASK-415 |
| TASK-417 | [BE] | Lectures : alertes reportées masquées, onglet « Reportées », accusées après les autres | 3h | TASK-415 |
| TASK-418 | [BE] | API d'accusé de réception et de report des alertes | 2,5h | TASK-416 |
| TASK-419 | [FE-WEB] | Boutons, formulaire de report et onglet « Reportées » | 4,5h | TASK-413, TASK-417, TASK-416, TASK-402 |
| TASK-420 | [BE] | Jeu fictif : une alerte accusée, une reportée, une revenue | 1h | TASK-414 |
| TASK-421 | [TEST] | Behat accusé de réception et report, parité écran/API | 3,5h | TASK-418, TASK-419, TASK-420 |
| TASK-422 | [REV] | Revue DoD et fidélité US-054 | 1h | TASK-421, TASK-378 |

**Total estimé** : 29h

## US-055 : Accueil utile quand rien n'est en alerte (Epic EPIC-004, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-423 | [UX] | Maquettes des accueils sans alerte et du bandeau de contrôle en retard | 3h | - |
| TASK-424 | [BE] | Prochaines échéances du périmètre et date du dernier contrôle | 3h | TASK-407, TASK-417 |
| TASK-425 | [BE] | API d'accueil : prochaines échéances et dernier contrôle | 2h | TASK-424 |
| TASK-426 | [FE-WEB] | Cartes « Aucune alerte » des accueils : échéances et dernier contrôle | 3h | TASK-423, TASK-424 |
| TASK-427 | [TEST] | Behat de l'accueil sans alerte et parité API | 2,5h | TASK-425, TASK-426 |
| TASK-428 | [REV] | Revue DoD et fidélité US-055 | 1h | TASK-427, TASK-378 |

**Total estimé** : 14,5h

## US-056 : Surveiller le mécanisme d'alerte (Epic EPIC-004, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-405 | [DOC] | ADR-013 : contrôle périodique des alertes, report et surveillance | 2,5h | - |
| TASK-406 | [DB] | Table controle_alertes (migration lane B) | 1,5h | TASK-405 |
| TASK-407 | [BE] | Contrôle de tous les projets et règle de retard de 24 heures | 4h | TASK-406 |
| TASK-408 | [BE] | Planification horaire du contrôle des alertes | 2,5h | TASK-407 |
| TASK-409 | [BE] | API GET /api/v1/alertes/controle et droit de lecture | 2h | TASK-407 |
| TASK-410 | [FE-WEB] | Bandeau « contrôle en retard » sur l'accueil de l'administrateur | 2,5h | TASK-409, TASK-423 |
| TASK-411 | [TEST] | Behat du contrôle des alertes et parité écran/API | 2,5h | TASK-408, TASK-410 |
| TASK-412 | [REV] | Revue DoD et fidélité US-056 | 1h | TASK-411, TASK-378 |

**Total estimé** : 18,5h

## US-057 : Dashboard Projets du directeur (Epic EPIC-004, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-429 | [UX] | Maquettes sombre, mobile et états du dashboard Projets | 4h | - |
| TASK-430 | [DOC] | Compléter l'ADR-012 : formules du dashboard Projets et règle de cohérence accueil / dashboards | 2h | - |
| TASK-431 | [BE] | Formules pures du dashboard Projets | 4h | TASK-430 |
| TASK-432 | [BE] | Lecture DBAL du dashboard Projets (santé, dérive, marge, liste) | 5h | TASK-431 |
| TASK-433 | [BE] | Requête ConsulterDashboardProjets, droit du directeur et masquage des coûts | 3,5h | TASK-432 |
| TASK-434 | [BE] | API GET /api/v1/bu/projets | 2,5h | TASK-433 |
| TASK-435 | [FE-WEB] | Section « Dashboards » du menu du directeur | 1,5h | TASK-402 |
| TASK-436 | [FE-WEB] | Dashboard Projets : tuiles, graphique de dérive et tableau des projets actifs | 4,5h | TASK-429, TASK-433, TASK-435 |
| TASK-437 | [FE-WEB] | Composant Graphique : type « nuage » pour la marge selon la dérive | 4,5h | TASK-436, TASK-378 |
| TASK-438 | [BE] | Jeu fictif : douze projets actifs, trois critiques, deux types de contrat | 2h | TASK-431 |
| TASK-439 | [TEST] | Behat « Dashboard Projets », parité écran/API et performance | 4h | TASK-434, TASK-437, TASK-438 |
| TASK-440 | [REV] | Revue DoD et fidélité US-057 | 1h | TASK-439, TASK-378 |

**Total estimé** : 38,5h

## US-058 : Filtres sur chaque dashboard (Epic EPIC-004, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-441 | [UX] | Maquette de la barre de filtres commune aux trois dashboards | 2,5h | - |
| TASK-442 | [BE] | Filtres communs : FiltresDashboard (listes fermées, paramètres d'adresse) | 3h | TASK-431 |
| TASK-443 | [BE] | Filtres client, type et chef de projet dans les trois lectures DBAL | 4h | TASK-442, TASK-432 |
| TASK-444 | [BE] | Paramètres de filtre des API des trois dashboards | 2h | TASK-443 |
| TASK-445 | [FE-WEB] | Barre de filtres commune (Live Component) sur les trois dashboards | 5h | TASK-441, TASK-443, TASK-436 |
| TASK-446 | [TEST] | Behat des filtres, cohérence totaux / graphiques et parité écran/API | 4h | TASK-444, TASK-445 |
| TASK-447 | [REV] | Revue DoD et fidélité US-058 | 1h | TASK-446, TASK-378 |

**Total estimé** : 21,5h

## US-059 : Accueil du directeur construit à partir des dashboards (Epic EPIC-004, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-448 | [TEST] | Inventaire des chiffres de l'accueil et test de cohérence écrit d'abord | 2,5h | TASK-430 |
| TASK-449 | [BE] | L'accueil du directeur lit les handlers des dashboards | 4h | TASK-448, TASK-433, TASK-424 |
| TASK-450 | [FE-WEB] | Tuiles de l'accueil du directeur : lien vers leur dashboard | 2,5h | TASK-449, TASK-445 |
| TASK-451 | [TEST] | Behat de cohérence accueil / dashboards | 3h | TASK-450 |
| TASK-452 | [REV] | Revue DoD et fidélité US-059 | 1h | TASK-451, TASK-378, TASK-428 |

**Total estimé** : 13h

## US-060 : Suivre au plus trois risques majeurs (Epic EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-453 | [UX] | Maquettes des risques majeurs et des actions échues du point hebdomadaire | 4h | - |
| TASK-454 | [DB] | Table risque (migration lane D) | 2h | - |
| TASK-455 | [BE] | Domaine Risque, plafond de trois et action échue | 4h | TASK-454 |
| TASK-456 | [BE] | Commandes DeclarerRisque, ModifierRisque, CloreRisque et ListerRisques | 4h | TASK-455 |
| TASK-457 | [BE] | Point hebdomadaire : actions de risque échues en tête | 3,5h | TASK-456 |
| TASK-458 | [BE] | API des risques d'un projet | 3h | TASK-456 |
| TASK-459 | [FE-WEB] | Carte « Risques majeurs » et formulaire sur la fiche projet | 4,5h | TASK-453, TASK-456, TASK-458 |
| TASK-460 | [FE-WEB] | Bandeau des actions de risque échues en tête du point hebdomadaire | 3h | TASK-453, TASK-457 |
| TASK-461 | [BE] | Jeu fictif : risques sur trois projets dont une action échue | 1,5h | TASK-454 |
| TASK-462 | [TEST] | Behat des risques majeurs, de l'action échue en tête du point et parité API | 4h | TASK-459, TASK-460, TASK-458, TASK-461 |
| TASK-463 | [REV] | Revue DoD et fidélité US-060 | 1h | TASK-462, TASK-378 |

**Total estimé** : 34,5h

## US-061 : Confronter le staffing prévu et le reste à faire (Epic EPIC-002, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-464 | [UX] | Maquette de la confrontation du staffing prévu et du reste à faire | 3h | - |
| TASK-465 | [BE] | Formule pure : écart staffing / reste à faire et date de fin résultante | 3,5h | TASK-430 |
| TASK-466 | [BE] | Lecture du cumul d'affectations du projet sur 26 semaines et API | 4h | TASK-465 |
| TASK-467 | [FE-WEB] | Carte de confrontation sur le staffing du projet et rappel sur la fiche | 4h | TASK-464, TASK-466 |
| TASK-468 | [BE] | Jeu fictif : un projet couvert, un insuffisamment couvert, un sans reste à faire | 1h | TASK-465 |
| TASK-469 | [TEST] | Behat de la confrontation staffing / reste à faire et parité API | 3h | TASK-467, TASK-468 |
| TASK-470 | [REV] | Revue DoD et fidélité US-061 | 1h | TASK-469, TASK-378 |

**Total estimé** : 19,5h

## US-062 : Détail des temps par personne, profil, lot et semaine (Epic EPIC-002, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-471 | [UX] | Maquettes du détail des temps du projet | 4h | - |
| TASK-472 | [BE] | Domaine : regroupement des temps et temps non saisis | 3h | - |
| TASK-473 | [BE] | Lecture DBAL des temps par semaine, personne, profil et lot | 4h | TASK-472 |
| TASK-474 | [BE] | Requête ConsulterTemps, droit du projet et API | 3h | TASK-473 |
| TASK-475 | [FE-WEB] | Sous-écran « Temps » de la fiche projet | 5h | TASK-471, TASK-474 |
| TASK-476 | [BE] | Jeu fictif : temps par personne et une semaine non saisie | 1h | TASK-472 |
| TASK-477 | [TEST] | Behat du détail des temps et parité écran/API | 3,5h | TASK-475, TASK-476 |
| TASK-478 | [REV] | Revue DoD et fidélité US-062 | 1h | TASK-477, TASK-378 |

**Total estimé** : 24,5h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-377 | [OPS] | Worktrees depuis la tête de la branche du sprint, fusion refusée sur base ancienne | 3h | - |
| TASK-378 | [OPS] | Comparaison à la maquette : porte de fin de lane | 3h | - |
| TASK-379 | [OPS] | Rapport d'audit en deux temps : constats au premier tiers du budget de tours | 2h | - |
| TASK-380 | [OPS] | Pré-clôture à mi-sprint : audits, mises à jour, optimisations, écarts aux maquettes | 4h | TASK-412, TASK-386, TASK-404, TASK-440, TASK-379 |
| TASK-381 | [OPS] | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3h | TASK-422, TASK-428, TASK-440, TASK-447, TASK-452, TASK-463, TASK-470, TASK-478, TASK-396 |
| TASK-382 | [OPS] | Pré-clôture finale avant la PR : audits, mises à jour, optimisations, écarts aux maquettes | 5h | TASK-380, TASK-381, TASK-422, TASK-428, TASK-412, TASK-440, TASK-447, TASK-452, TASK-463, TASK-470, TASK-478 |
| TASK-383 | [REV] | Revue des actions de la rétro du sprint 7 | 1h | TASK-377, TASK-378, TASK-379, TASK-382 |
| TASK-479 | [REV] | Démonstration du sprint sur demo après merge | 3h | TASK-382, TASK-383, TASK-404, TASK-386, TASK-396, TASK-422, TASK-428, TASK-412, TASK-440, TASK-447, TASK-452, TASK-463, TASK-470, TASK-478, TASK-387 |

**Total estimé** : 24h

## Graphe de dépendances

```mermaid
graph TD
    TASK-412 --> TASK-380
    TASK-386 --> TASK-380
    TASK-404 --> TASK-380
    TASK-440 --> TASK-380
    TASK-379 --> TASK-380
    TASK-422 --> TASK-381
    TASK-428 --> TASK-381
    TASK-440 --> TASK-381
    TASK-447 --> TASK-381
    TASK-452 --> TASK-381
    TASK-463 --> TASK-381
    TASK-470 --> TASK-381
    TASK-478 --> TASK-381
    TASK-396 --> TASK-381
    TASK-380 --> TASK-382
    TASK-381 --> TASK-382
    TASK-422 --> TASK-382
    TASK-428 --> TASK-382
    TASK-412 --> TASK-382
    TASK-440 --> TASK-382
    TASK-447 --> TASK-382
    TASK-452 --> TASK-382
    TASK-463 --> TASK-382
    TASK-470 --> TASK-382
    TASK-478 --> TASK-382
    TASK-377 --> TASK-383
    TASK-378 --> TASK-383
    TASK-379 --> TASK-383
    TASK-382 --> TASK-383
    TASK-384 --> TASK-385
    TASK-385 --> TASK-386
    TASK-384 --> TASK-387
    TASK-378 --> TASK-390
    TASK-392 --> TASK-393
    TASK-388 --> TASK-395
    TASK-389 --> TASK-395
    TASK-390 --> TASK-395
    TASK-391 --> TASK-395
    TASK-393 --> TASK-395
    TASK-394 --> TASK-395
    TASK-395 --> TASK-396
    TASK-378 --> TASK-396
    TASK-378 --> TASK-402
    TASK-397 --> TASK-403
    TASK-398 --> TASK-403
    TASK-399 --> TASK-403
    TASK-400 --> TASK-403
    TASK-401 --> TASK-403
    TASK-402 --> TASK-403
    TASK-403 --> TASK-404
    TASK-378 --> TASK-404
    TASK-405 --> TASK-406
    TASK-406 --> TASK-407
    TASK-407 --> TASK-408
    TASK-407 --> TASK-409
    TASK-409 --> TASK-410
    TASK-423 --> TASK-410
    TASK-408 --> TASK-411
    TASK-410 --> TASK-411
    TASK-411 --> TASK-412
    TASK-378 --> TASK-412
    TASK-405 --> TASK-414
    TASK-414 --> TASK-415
    TASK-415 --> TASK-416
    TASK-415 --> TASK-417
    TASK-416 --> TASK-418
    TASK-413 --> TASK-419
    TASK-417 --> TASK-419
    TASK-416 --> TASK-419
    TASK-402 --> TASK-419
    TASK-414 --> TASK-420
    TASK-418 --> TASK-421
    TASK-419 --> TASK-421
    TASK-420 --> TASK-421
    TASK-421 --> TASK-422
    TASK-378 --> TASK-422
    TASK-407 --> TASK-424
    TASK-417 --> TASK-424
    TASK-424 --> TASK-425
    TASK-423 --> TASK-426
    TASK-424 --> TASK-426
    TASK-425 --> TASK-427
    TASK-426 --> TASK-427
    TASK-427 --> TASK-428
    TASK-378 --> TASK-428
    TASK-430 --> TASK-431
    TASK-431 --> TASK-432
    TASK-432 --> TASK-433
    TASK-433 --> TASK-434
    TASK-402 --> TASK-435
    TASK-429 --> TASK-436
    TASK-433 --> TASK-436
    TASK-435 --> TASK-436
    TASK-436 --> TASK-437
    TASK-378 --> TASK-437
    TASK-431 --> TASK-438
    TASK-434 --> TASK-439
    TASK-437 --> TASK-439
    TASK-438 --> TASK-439
    TASK-439 --> TASK-440
    TASK-378 --> TASK-440
    TASK-431 --> TASK-442
    TASK-442 --> TASK-443
    TASK-432 --> TASK-443
    TASK-443 --> TASK-444
    TASK-441 --> TASK-445
    TASK-443 --> TASK-445
    TASK-436 --> TASK-445
    TASK-444 --> TASK-446
    TASK-445 --> TASK-446
    TASK-446 --> TASK-447
    TASK-378 --> TASK-447
    TASK-430 --> TASK-448
    TASK-448 --> TASK-449
    TASK-433 --> TASK-449
    TASK-424 --> TASK-449
    TASK-449 --> TASK-450
    TASK-445 --> TASK-450
    TASK-450 --> TASK-451
    TASK-451 --> TASK-452
    TASK-378 --> TASK-452
    TASK-428 --> TASK-452
    TASK-454 --> TASK-455
    TASK-455 --> TASK-456
    TASK-456 --> TASK-457
    TASK-456 --> TASK-458
    TASK-453 --> TASK-459
    TASK-456 --> TASK-459
    TASK-458 --> TASK-459
    TASK-453 --> TASK-460
    TASK-457 --> TASK-460
    TASK-454 --> TASK-461
    TASK-459 --> TASK-462
    TASK-460 --> TASK-462
    TASK-458 --> TASK-462
    TASK-461 --> TASK-462
    TASK-462 --> TASK-463
    TASK-378 --> TASK-463
    TASK-430 --> TASK-465
    TASK-465 --> TASK-466
    TASK-464 --> TASK-467
    TASK-466 --> TASK-467
    TASK-465 --> TASK-468
    TASK-467 --> TASK-469
    TASK-468 --> TASK-469
    TASK-469 --> TASK-470
    TASK-378 --> TASK-470
    TASK-472 --> TASK-473
    TASK-473 --> TASK-474
    TASK-471 --> TASK-475
    TASK-474 --> TASK-475
    TASK-472 --> TASK-476
    TASK-475 --> TASK-477
    TASK-476 --> TASK-477
    TASK-477 --> TASK-478
    TASK-378 --> TASK-478
    TASK-382 --> TASK-479
    TASK-383 --> TASK-479
    TASK-404 --> TASK-479
    TASK-386 --> TASK-479
    TASK-396 --> TASK-479
    TASK-422 --> TASK-479
    TASK-428 --> TASK-479
    TASK-412 --> TASK-479
    TASK-440 --> TASK-479
    TASK-447 --> TASK-479
    TASK-452 --> TASK-479
    TASK-463 --> TASK-479
    TASK-470 --> TASK-479
    TASK-478 --> TASK-479
    TASK-387 --> TASK-479
```

Chemin critique : US-050 (fusion de `Statut` et `StatutCalcule`, 38 fichiers) passe seule le jour 1, avant les lanes. Puis US-046 et US-047 (staffing, ~63 h) dans une même lane. Les maquettes sombre et mobile de Staffing et Finance et le formulaire de besoin doivent être validés par le PO avant leur intégration. Fichiers partagés à risque : menu latéral, jeu fictif, `docs/openapi.json`.

## Répartition par couche

| Type | Tâches | Heures |
|------|--------|--------|
| [OPS] | 6 | 20h |
| [UX] | 8 | 26h |
| [DB] | 3 | 5,5h |
| [BE] | 36 | 107h |
| [FE-WEB] | 20 | 61h |
| [TEST] | 13 | 38h |
| [DOC] | 3 | 5,5h |
| [REV] | 14 | 15,5h |

## Conventions

- ID `TASK-[NNN]`, taille 0,5 h à 8 h, un responsable par tâche, au plus 2 tâches en cours.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do | in-progress | done | blocked`.
- Une tâche est terminée quand ses critères de validation et sa DoD sont cochés.
