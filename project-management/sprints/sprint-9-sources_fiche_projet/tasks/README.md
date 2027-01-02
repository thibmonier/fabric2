# Tâches — Sprint 9 (Sources et fiche projet)

> Statuts suivis dans `.bmad/sprint-status.yaml` (`to-do | in-progress | done | blocked`), jamais ici.

## Synthèse

| US | Titre | Points | Tâches | Heures |
|----|-------|--------|--------|--------|
| US-059 | Accueil du directeur construit à partir des dashboards | 2 | 6 | 16h |
| US-063 | Confronter le staffing et le reste à faire profil par profil | 8 | 11 | 35h |
| US-064 | Onglets de la fiche projet : Synthèse, Staffing, Temps, Point hebdomadaire, Échéancier | 5 | 6 | 18h |
| US-065 | Répondre 404 pour un projet hors périmètre sur tous les écrans et API du projet | 2 | 3 | 7h |
| US-066 | Corriger les écarts de la démonstration du sprint 8 | 2 | 6 | 13h |
| US-067 | Importer l'export CSV « people » de Float | 5 | 10 | 26h |
| US-068 | Garder la dernière valeur connue quand une source est indisponible | 3 | 6 | 15h |
| US-069 | Afficher les écarts entre sources | 3 | 7 | 19,5h |
| US-070 | Préparer le point CP / DP avec l'IA | 5 | 9 | 28,5h |
| US-071 | Importer l'export Everwin des temps passés par personne et par projet (en attente d'un exemple) | 3 | 4 | 10h |
| - | Tâches transverses | - | 8 | 25h |
| **Total** | | **38** | **76** | **213h** |

## US-059 : Accueil du directeur construit à partir des dashboards (Epic EPIC-004, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-502 | [UX] | Maquette de la liste des projets sous leur marge vendue et libellés de périmètre | 2h | - |
| TASK-503 | [BE] | Règle unique de marge perdue d'un projet, partagée par l'accueil et Finance | 3,5h | - |
| TASK-504 | [BE] | Finance : liste des projets sous leur marge vendue (lecture, handler, API) | 3h | TASK-503 |
| TASK-505 | [FE-WEB] | Accueil : « Marge perdue » nommée par son périmètre avec lien ; Finance : liste sous marge vendue | 3,5h | TASK-502, TASK-504 |
| TASK-506 | [TEST] | Behat de la marge perdue et cohérence accueil / Finance | 3h | TASK-505 |
| TASK-507 | [REV] | Revue DoD et fidélité US-059 (reprise) | 1h | TASK-506 |

**Total estimé** : 16h

## US-063 : Confronter le staffing et le reste à faire profil par profil (Epic EPIC-002, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-522 | [DOC] | ADR-014 : reste à faire ventilé par profil et confrontation par profil | 2h | - |
| TASK-523 | [UX] | Maquette de la saisie du reste à faire par lot et par profil | 2,5h | - |
| TASK-524 | [DB] | Index du reste à faire par lot et profil (migration lane B) | 1,5h | TASK-522 |
| TASK-525 | [BE] | Domaine : reste à faire par profil, dernière saisie par couple et confrontation par profil | 4h | TASK-522 |
| TASK-526 | [BE] | Lecture DBAL : reste à faire par profil et affectations par profil sur 26 semaines | 3,5h | TASK-525, TASK-524 |
| TASK-527 | [BE] | Commandes de saisie par profil, ConfronterStaffingHandler par profil et API | 4h | TASK-526 |
| TASK-528 | [FE-WEB] | Saisie du reste à faire par lot et par profil | 5h | TASK-523, TASK-527 |
| TASK-529 | [BE] | Jeu fictif : quatre profils avec reste à faire, dont deux non couverts, un non ventilé | 1,5h | TASK-525 |
| TASK-530 | [FE-WEB] | Carte de confrontation par profil : graphique, tableau et « Comment lire » | 6h | TASK-523, TASK-527, TASK-493 |
| TASK-531 | [TEST] | Behat de la saisie par profil et de la confrontation par profil, parité API | 4h | TASK-528, TASK-530, TASK-529 |
| TASK-532 | [REV] | Revue DoD et fidélité US-063 | 1h | TASK-531 |

**Total estimé** : 35h

## US-064 : Onglets de la fiche projet : Synthèse, Staffing, Temps, Point hebdomadaire, Échéancier (Epic EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-490 | [UX] | Maquettes de la barre d'onglets : Point hebdomadaire, Échéancier, 375 px | 2,5h | - |
| TASK-491 | [BE] | Modèle des onglets du projet et routes de chaque onglet | 2,5h | TASK-487 |
| TASK-492 | [FE-WEB] | Composant Onglets : barre commune, navigation clavier, Turbo | 5h | TASK-490, TASK-491 |
| TASK-493 | [FE-WEB] | Brancher les cinq pages sur les onglets et retirer boutons et menu contextuel | 4h | TASK-492 |
| TASK-494 | [TEST] | Behat des onglets : navigation, clavier, 375 px, 404 | 3h | TASK-493 |
| TASK-495 | [REV] | Revue DoD et fidélité US-064 | 1h | TASK-494 |

**Total estimé** : 18h

## US-065 : Répondre 404 pour un projet hors périmètre sur tous les écrans et API du projet (Epic EPIC-002, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-487 | [BE] | 404 hors périmètre sur les écrans et l'API de la fiche, du reste à faire, des notes, de l'échéancier, du staffing et de l'arbitrage | 3,5h | - |
| TASK-488 | [TEST] | Test paramétré de toutes les routes projet (404 hors périmètre) et garde d'architecture | 3h | TASK-487 |
| TASK-489 | [REV] | Revue DoD US-065 | 0,5h | TASK-488 |

**Total estimé** : 7h

## US-066 : Corriger les écarts de la démonstration du sprint 8 (Epic EPIC-004, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-496 | [FE-WEB] | « Filtre ignoré » : libellés des valeurs au lieu des codes | 1,5h | - |
| TASK-497 | [BE] | Nuage : légende « 8 projets sur 12 » et liste des projets absents | 3h | - |
| TASK-498 | [FE-WEB] | « Marge finale » sur une ligne et choix « Par lot » avec ses voisins | 2,5h | TASK-493 |
| TASK-499 | [BE] | Action échue : ouvrir la note d'origine et le dire | 3h | - |
| TASK-500 | [TEST] | Behat des écarts de la démonstration du sprint 8 | 2h | TASK-496, TASK-497, TASK-498, TASK-499 |
| TASK-501 | [REV] | Revue DoD, captures à 1 470 px et 375 px (US-066) | 1h | TASK-500 |

**Total estimé** : 13h

## US-067 : Importer l'export CSV « people » de Float (Epic EPIC-006, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-508 | [DOC] | ADR-015 : import de l'export CSV « people » de Float à la place de l'API | 2h | - |
| TASK-509 | [UX] | Maquette de la carte « Float (export CSV) » de l'écran Imports | 2h | - |
| TASK-510 | [BE] | Fixtures fictives : export « people » de test (noms inventés) | 1,5h | TASK-508 |
| TASK-511 | [BE] | Analyseur du CSV « people » : préambule, semaines, lignes de personne | 5h | TASK-508, TASK-510 |
| TASK-512 | [BE] | FloatPeopleSourceAdapter : lot au format commun, correspondances, contrôle des totaux | 3,5h | TASK-511 |
| TASK-513 | [BE] | Brancher la source « float-people » : dépôt, rejeu, fraîcheur, API | 3h | TASK-512 |
| TASK-514 | [FE-WEB] | Écran Imports : carte « Float (export CSV) » et résumé | 3h | TASK-509, TASK-513 |
| TASK-515 | [TEST] | Tests de l'import CSV Float : unitaires, Behat, rejeu, parité API | 4h | TASK-514 |
| TASK-516 | [DOC] | Clore US-043 côté Float (« remplacée par l'import CSV ») et mode d'emploi de l'export | 1h | TASK-508 |
| TASK-517 | [REV] | Revue DoD et fidélité US-067 | 1h | TASK-515, TASK-516 |

**Total estimé** : 26h

## US-068 : Garder la dernière valeur connue quand une source est indisponible (Epic EPIC-006, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-533 | [UX] | Maquette du bandeau « source indisponible, dernière valeur connue » | 2,5h | - |
| TASK-534 | [BE] | Règle « source disponible » et dernière valeur connue | 4h | - |
| TASK-535 | [BE] | API de fraîcheur : disponibilité et dernière valeur connue | 1,5h | TASK-534 |
| TASK-536 | [FE-WEB] | Bandeau de la coque et liste des sources : avertissement et dernière valeur | 3h | TASK-533, TASK-534 |
| TASK-537 | [TEST] | Behat de la dernière valeur connue et parité API | 3h | TASK-535, TASK-536 |
| TASK-538 | [REV] | Revue DoD et fidélité US-068 | 1h | TASK-537 |

**Total estimé** : 15h

## US-069 : Afficher les écarts entre sources (Epic EPIC-006, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-539 | [UX] | Maquette de l'écran « Écarts entre sources » | 3h | - |
| TASK-540 | [BE] | Règle d'écart entre sources et tolérance | 3h | - |
| TASK-541 | [BE] | Lecture DBAL des écarts et handler ConsulterEcartsSources | 3,5h | TASK-540 |
| TASK-542 | [BE] | API GET /api/v1/integration/ecarts | 2h | TASK-541 |
| TASK-543 | [FE-WEB] | Écran « Écarts entre sources » | 4h | TASK-539, TASK-541 |
| TASK-544 | [TEST] | Behat des écarts entre sources et parité écran/API | 3h | TASK-542, TASK-543 |
| TASK-545 | [REV] | Revue DoD et fidélité US-069 | 1h | TASK-544 |

**Total estimé** : 19,5h

## US-070 : Préparer le point CP / DP avec l'IA (Epic EPIC-006, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-546 | [UX] | Maquettes de la préparation du point CP / DP | 4h | - |
| TASK-547 | [DOC] | ADR-011 complété : préparation du point CP / DP par l'IA | 1,5h | - |
| TASK-548 | [BE] | Domaine de la préparation : éléments sourcés et consigne | 3,5h | TASK-547 |
| TASK-549 | [BE] | PreparerPointCpDpHandler : collecte, pseudonymisation, appel et validation | 4h | TASK-548 |
| TASK-550 | [BE] | Adaptateur simulé déterministe, adaptateur réel derrière la clé, garde « aucun appel réel » | 3h | TASK-548 |
| TASK-551 | [BE] | API POST /api/v1/projets/{id}/preparation-point | 2,5h | TASK-549, TASK-550 |
| TASK-552 | [FE-WEB] | Écran « Préparer le point CP / DP » : éléments sourcés et validation | 5h | TASK-546, TASK-551, TASK-493 |
| TASK-553 | [TEST] | Behat de la préparation, parité API et garde « aucun appel réel » | 4h | TASK-552 |
| TASK-554 | [REV] | Revue DoD et fidélité US-070 | 1h | TASK-553 |

**Total estimé** : 28,5h

## US-071 : Importer l'export Everwin des temps passés par personne et par projet (en attente d'un exemple) (Epic EPIC-006, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-518 | [DOC] | Obtenir et analyser un exemple d'export Everwin (bloqué : exemple du PO) | 1,5h | TASK-508 |
| TASK-519 | [BE] | EverwinSourceAdapter et analyseur du CSV d'Everwin (estimation provisoire) | 5h | TASK-518 |
| TASK-520 | [TEST] | Tests de l'import CSV Everwin (estimation provisoire) | 3h | TASK-519 |
| TASK-521 | [REV] | Revue DoD US-071 | 0,5h | TASK-520 |

**Total estimé** : 10h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-480 | [OPS] | Migrations appliquées automatiquement au démarrage de l'environnement local | 3h | - |
| TASK-481 | [OPS] | Tableau « maquette → livré / écart admis » dans chaque fiche d'écran (action 2 de la rétro du sprint 8) | 3h | - |
| TASK-482 | [OPS] | Diagnostic des plantages FrankenPHP (code 139) : relevé automatique à l'arrêt | 3h | - |
| TASK-483 | [OPS] | Pré-clôture à mi-sprint : audits, mises à jour, optimisations, écarts aux maquettes | 4h | TASK-489, TASK-495, TASK-507, TASK-517, TASK-482 |
| TASK-484 | [OPS] | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3h | TASK-532, TASK-495, TASK-501, TASK-517, TASK-538, TASK-545, TASK-554, TASK-507 |
| TASK-485 | [OPS] | Pré-clôture finale avant la PR : audits, mises à jour, optimisations, écarts aux maquettes | 5h | TASK-483, TASK-484, TASK-532, TASK-501, TASK-538, TASK-545, TASK-554, TASK-521 |
| TASK-486 | [REV] | Revue des actions de la rétro du sprint 8 | 1h | TASK-481, TASK-482, TASK-485 |
| TASK-555 | [REV] | Démonstration du sprint sur demo après merge | 3h | TASK-485, TASK-486, TASK-507, TASK-532, TASK-495, TASK-489, TASK-501, TASK-517, TASK-538, TASK-545, TASK-554 |

**Total estimé** : 25h

## Graphe de dépendances

```mermaid
graph TD
    TASK-489 --> TASK-483
    TASK-495 --> TASK-483
    TASK-507 --> TASK-483
    TASK-517 --> TASK-483
    TASK-482 --> TASK-483
    TASK-532 --> TASK-484
    TASK-495 --> TASK-484
    TASK-501 --> TASK-484
    TASK-517 --> TASK-484
    TASK-538 --> TASK-484
    TASK-545 --> TASK-484
    TASK-554 --> TASK-484
    TASK-507 --> TASK-484
    TASK-483 --> TASK-485
    TASK-484 --> TASK-485
    TASK-532 --> TASK-485
    TASK-501 --> TASK-485
    TASK-538 --> TASK-485
    TASK-545 --> TASK-485
    TASK-554 --> TASK-485
    TASK-521 --> TASK-485
    TASK-481 --> TASK-486
    TASK-482 --> TASK-486
    TASK-485 --> TASK-486
    TASK-487 --> TASK-488
    TASK-488 --> TASK-489
    TASK-487 --> TASK-491
    TASK-490 --> TASK-492
    TASK-491 --> TASK-492
    TASK-492 --> TASK-493
    TASK-493 --> TASK-494
    TASK-494 --> TASK-495
    TASK-493 --> TASK-498
    TASK-496 --> TASK-500
    TASK-497 --> TASK-500
    TASK-498 --> TASK-500
    TASK-499 --> TASK-500
    TASK-500 --> TASK-501
    TASK-503 --> TASK-504
    TASK-502 --> TASK-505
    TASK-504 --> TASK-505
    TASK-505 --> TASK-506
    TASK-506 --> TASK-507
    TASK-508 --> TASK-510
    TASK-508 --> TASK-511
    TASK-510 --> TASK-511
    TASK-511 --> TASK-512
    TASK-512 --> TASK-513
    TASK-509 --> TASK-514
    TASK-513 --> TASK-514
    TASK-514 --> TASK-515
    TASK-508 --> TASK-516
    TASK-515 --> TASK-517
    TASK-516 --> TASK-517
    TASK-508 --> TASK-518
    TASK-518 --> TASK-519
    TASK-519 --> TASK-520
    TASK-520 --> TASK-521
    TASK-522 --> TASK-524
    TASK-522 --> TASK-525
    TASK-525 --> TASK-526
    TASK-524 --> TASK-526
    TASK-526 --> TASK-527
    TASK-523 --> TASK-528
    TASK-527 --> TASK-528
    TASK-525 --> TASK-529
    TASK-523 --> TASK-530
    TASK-527 --> TASK-530
    TASK-493 --> TASK-530
    TASK-528 --> TASK-531
    TASK-530 --> TASK-531
    TASK-529 --> TASK-531
    TASK-531 --> TASK-532
    TASK-534 --> TASK-535
    TASK-533 --> TASK-536
    TASK-534 --> TASK-536
    TASK-535 --> TASK-537
    TASK-536 --> TASK-537
    TASK-537 --> TASK-538
    TASK-540 --> TASK-541
    TASK-541 --> TASK-542
    TASK-539 --> TASK-543
    TASK-541 --> TASK-543
    TASK-542 --> TASK-544
    TASK-543 --> TASK-544
    TASK-544 --> TASK-545
    TASK-547 --> TASK-548
    TASK-548 --> TASK-549
    TASK-548 --> TASK-550
    TASK-549 --> TASK-551
    TASK-550 --> TASK-551
    TASK-546 --> TASK-552
    TASK-551 --> TASK-552
    TASK-493 --> TASK-552
    TASK-552 --> TASK-553
    TASK-553 --> TASK-554
    TASK-485 --> TASK-555
    TASK-486 --> TASK-555
    TASK-507 --> TASK-555
    TASK-532 --> TASK-555
    TASK-495 --> TASK-555
    TASK-489 --> TASK-555
    TASK-501 --> TASK-555
    TASK-517 --> TASK-555
    TASK-538 --> TASK-555
    TASK-545 --> TASK-555
    TASK-554 --> TASK-555
```

Chemin critique : US-050 (fusion de `Statut` et `StatutCalcule`, 38 fichiers) passe seule le jour 1, avant les lanes. Puis US-046 et US-047 (staffing, ~63 h) dans une même lane. Les maquettes sombre et mobile de Staffing et Finance et le formulaire de besoin doivent être validés par le PO avant leur intégration. Fichiers partagés à risque : menu latéral, jeu fictif, `docs/openapi.json`.

## Répartition par couche

| Type | Tâches | Heures |
|------|--------|--------|
| [OPS] | 6 | 21h |
| [UX] | 7 | 18,5h |
| [DB] | 1 | 1,5h |
| [BE] | 24 | 76,5h |
| [FE-WEB] | 11 | 42,5h |
| [TEST] | 10 | 32h |
| [DOC] | 5 | 8h |
| [REV] | 12 | 13h |

## Conventions

- ID `TASK-[NNN]`, taille 0,5 h à 8 h, un responsable par tâche, au plus 2 tâches en cours.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do | in-progress | done | blocked`.
- Une tâche est terminée quand ses critères de validation et sa DoD sont cochés.
