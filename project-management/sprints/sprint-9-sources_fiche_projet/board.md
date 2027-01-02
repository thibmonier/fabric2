# Sprint 9 - Kanban Board

> **Vue générée** : régénérée depuis `.bmad/sprint-status.yaml` par `/bear-workflow:status --board`. Ne pas éditer à la main.
> **Sprint Goal**: Le directeur lit une marge perdue unique, partagée par l'accueil et Finance ; le chef de projet navigue dans la fiche projet par onglets, confronte son staffing et son reste à faire profil par profil et ne voit plus les projets des autres (404) ; l'administrateur importe l'export CSV « people » de Float à la place de l'API, garde la dernière valeur connue quand une source manque et voit les écarts entre sources ; le directeur prépare son point CP / DP avec une IA simulée par défaut ; les écarts de la démonstration du sprint 8 sont corrigés.
> **Période**: 2027-01-04 → 2027-01-15

---

## to-do

| ID | US | Tâche | Estimation | Assigné |
|----|-----|-------|------------|---------|
| TASK-480 | transverse | Migrations appliquées automatiquement au démarrage de l'environnement local | 3h | @dev |
| TASK-481 | transverse | Tableau « maquette → livré / écart admis » dans chaque fiche d'écran (action 2 de la rétro du sprint 8) | 3h | @dev |
| TASK-482 | transverse | Diagnostic des plantages FrankenPHP (code 139) : relevé automatique à l'arrêt | 3h | @dev |
| TASK-483 | transverse | Pré-clôture à mi-sprint : audits, mises à jour, optimisations, écarts aux maquettes | 4h | @dev |
| TASK-484 | transverse | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3h | @dev |
| TASK-485 | transverse | Pré-clôture finale avant la PR : audits, mises à jour, optimisations, écarts aux maquettes | 5h | @dev |
| TASK-486 | transverse | Revue des actions de la rétro du sprint 8 | 1h | @dev |
| TASK-487 | US-065 | 404 hors périmètre sur les écrans et l'API de la fiche, du reste à faire, des notes, de l'échéancier, du staffing et de l'arbitrage | 3,5h | @dev |
| TASK-488 | US-065 | Test paramétré de toutes les routes projet (404 hors périmètre) et garde d'architecture | 3h | @dev |
| TASK-489 | US-065 | Revue DoD US-065 | 0,5h | @dev |
| TASK-490 | US-064 | Maquettes de la barre d'onglets : Point hebdomadaire, Échéancier, 375 px | 2,5h | @dev |
| TASK-491 | US-064 | Modèle des onglets du projet et routes de chaque onglet | 2,5h | @dev |
| TASK-492 | US-064 | Composant Onglets : barre commune, navigation clavier, Turbo | 5h | @dev |
| TASK-493 | US-064 | Brancher les cinq pages sur les onglets et retirer boutons et menu contextuel | 4h | @dev |
| TASK-494 | US-064 | Behat des onglets : navigation, clavier, 375 px, 404 | 3h | @dev |
| TASK-495 | US-064 | Revue DoD et fidélité US-064 | 1h | @dev |
| TASK-496 | US-066 | « Filtre ignoré » : libellés des valeurs au lieu des codes | 1,5h | @dev |
| TASK-497 | US-066 | Nuage : légende « 8 projets sur 12 » et liste des projets absents | 3h | @dev |
| TASK-498 | US-066 | « Marge finale » sur une ligne et choix « Par lot » avec ses voisins | 2,5h | @dev |
| TASK-499 | US-066 | Action échue : ouvrir la note d'origine et le dire | 3h | @dev |
| TASK-500 | US-066 | Behat des écarts de la démonstration du sprint 8 | 2h | @dev |
| TASK-501 | US-066 | Revue DoD, captures à 1 470 px et 375 px (US-066) | 1h | @dev |
| TASK-502 | US-059 | Maquette de la liste des projets sous leur marge vendue et libellés de périmètre | 2h | @dev |
| TASK-503 | US-059 | Règle unique de marge perdue d'un projet, partagée par l'accueil et Finance | 3,5h | @dev |
| TASK-504 | US-059 | Finance : liste des projets sous leur marge vendue (lecture, handler, API) | 3h | @dev |
| TASK-505 | US-059 | Accueil : « Marge perdue » nommée par son périmètre avec lien ; Finance : liste sous marge vendue | 3,5h | @dev |
| TASK-506 | US-059 | Behat de la marge perdue et cohérence accueil / Finance | 3h | @dev |
| TASK-507 | US-059 | Revue DoD et fidélité US-059 (reprise) | 1h | @dev |
| TASK-508 | US-067 | ADR-015 : import de l'export CSV « people » de Float à la place de l'API | 2h | @dev |
| TASK-509 | US-067 | Maquette de la carte « Float (export CSV) » de l'écran Imports | 2h | @dev |
| TASK-510 | US-067 | Fixtures fictives : export « people » de test (noms inventés) | 1,5h | @dev |
| TASK-511 | US-067 | Analyseur du CSV « people » : préambule, semaines, lignes de personne | 5h | @dev |
| TASK-512 | US-067 | FloatPeopleSourceAdapter : lot au format commun, correspondances, contrôle des totaux | 3,5h | @dev |
| TASK-513 | US-067 | Brancher la source « float-people » : dépôt, rejeu, fraîcheur, API | 3h | @dev |
| TASK-514 | US-067 | Écran Imports : carte « Float (export CSV) » et résumé | 3h | @dev |
| TASK-515 | US-067 | Tests de l'import CSV Float : unitaires, Behat, rejeu, parité API | 4h | @dev |
| TASK-516 | US-067 | Clore US-043 côté Float (« remplacée par l'import CSV ») et mode d'emploi de l'export | 1h | @dev |
| TASK-517 | US-067 | Revue DoD et fidélité US-067 | 1h | @dev |
| TASK-518 | US-071 | Obtenir et analyser un exemple d'export Everwin (bloqué : exemple du PO) | 1,5h | @dev |
| TASK-519 | US-071 | EverwinSourceAdapter et analyseur du CSV d'Everwin (estimation provisoire) | 5h | @dev |
| TASK-520 | US-071 | Tests de l'import CSV Everwin (estimation provisoire) | 3h | @dev |
| TASK-521 | US-071 | Revue DoD US-071 | 0,5h | @dev |
| TASK-522 | US-063 | ADR-014 : reste à faire ventilé par profil et confrontation par profil | 2h | @dev |
| TASK-523 | US-063 | Maquette de la saisie du reste à faire par lot et par profil | 2,5h | @dev |
| TASK-524 | US-063 | Index du reste à faire par lot et profil (migration lane B) | 1,5h | @dev |
| TASK-525 | US-063 | Domaine : reste à faire par profil, dernière saisie par couple et confrontation par profil | 4h | @dev |
| TASK-526 | US-063 | Lecture DBAL : reste à faire par profil et affectations par profil sur 26 semaines | 3,5h | @dev |
| TASK-527 | US-063 | Commandes de saisie par profil, ConfronterStaffingHandler par profil et API | 4h | @dev |
| TASK-528 | US-063 | Saisie du reste à faire par lot et par profil | 5h | @dev |
| TASK-529 | US-063 | Jeu fictif : quatre profils avec reste à faire, dont deux non couverts, un non ventilé | 1,5h | @dev |
| TASK-530 | US-063 | Carte de confrontation par profil : graphique, tableau et « Comment lire » | 6h | @dev |
| TASK-531 | US-063 | Behat de la saisie par profil et de la confrontation par profil, parité API | 4h | @dev |
| TASK-532 | US-063 | Revue DoD et fidélité US-063 | 1h | @dev |
| TASK-533 | US-068 | Maquette du bandeau « source indisponible, dernière valeur connue » | 2,5h | @dev |
| TASK-534 | US-068 | Règle « source disponible » et dernière valeur connue | 4h | @dev |
| TASK-535 | US-068 | API de fraîcheur : disponibilité et dernière valeur connue | 1,5h | @dev |
| TASK-536 | US-068 | Bandeau de la coque et liste des sources : avertissement et dernière valeur | 3h | @dev |
| TASK-537 | US-068 | Behat de la dernière valeur connue et parité API | 3h | @dev |
| TASK-538 | US-068 | Revue DoD et fidélité US-068 | 1h | @dev |
| TASK-539 | US-069 | Maquette de l'écran « Écarts entre sources » | 3h | @dev |
| TASK-540 | US-069 | Règle d'écart entre sources et tolérance | 3h | @dev |
| TASK-541 | US-069 | Lecture DBAL des écarts et handler ConsulterEcartsSources | 3,5h | @dev |
| TASK-542 | US-069 | API GET /api/v1/integration/ecarts | 2h | @dev |
| TASK-543 | US-069 | Écran « Écarts entre sources » | 4h | @dev |
| TASK-544 | US-069 | Behat des écarts entre sources et parité écran/API | 3h | @dev |
| TASK-545 | US-069 | Revue DoD et fidélité US-069 | 1h | @dev |
| TASK-546 | US-070 | Maquettes de la préparation du point CP / DP | 4h | @dev |
| TASK-547 | US-070 | ADR-011 complété : préparation du point CP / DP par l'IA | 1,5h | @dev |
| TASK-548 | US-070 | Domaine de la préparation : éléments sourcés et consigne | 3,5h | @dev |
| TASK-549 | US-070 | PreparerPointCpDpHandler : collecte, pseudonymisation, appel et validation | 4h | @dev |
| TASK-550 | US-070 | Adaptateur simulé déterministe, adaptateur réel derrière la clé, garde « aucun appel réel » | 3h | @dev |
| TASK-551 | US-070 | API POST /api/v1/projets/{id}/preparation-point | 2,5h | @dev |
| TASK-552 | US-070 | Écran « Préparer le point CP / DP » : éléments sourcés et validation | 5h | @dev |
| TASK-553 | US-070 | Behat de la préparation, parité API et garde « aucun appel réel » | 4h | @dev |
| TASK-554 | US-070 | Revue DoD et fidélité US-070 | 1h | @dev |
| TASK-555 | transverse | Démonstration du sprint sur demo après merge | 3h | @dev |

---

## in-progress

_Aucune tâche_

---

## review

_Aucune tâche_

---

## done

_Aucune tâche_

---

## blocked

_Aucune tâche_

---

## Métriques

- **Tâches** : 76 au total | 0 terminées (0%)
- **Heures** : 213h estimées | 0h passées | 213h restantes
- **Vélocité prévue** : 38 points engagés (capacité 40)

## User Stories du Sprint

| US | Points | Statut | Tasks | Progression |
|----|--------|--------|-------|-------------|
| US-059 | 2 | ready-for-dev | 6 | 0/6 |
| US-063 | 8 | ready-for-dev | 11 | 0/11 |
| US-064 | 5 | ready-for-dev | 6 | 0/6 |
| US-065 | 2 | ready-for-dev | 3 | 0/3 |
| US-066 | 2 | ready-for-dev | 6 | 0/6 |
| US-067 | 5 | ready-for-dev | 10 | 0/10 |
| US-068 | 3 | ready-for-dev | 6 | 0/6 |
| US-069 | 3 | ready-for-dev | 7 | 0/7 |
| US-070 | 5 | ready-for-dev | 9 | 0/9 |
| US-071 | 3 | ready-for-dev | 4 | 0/4 |

_Dernière génération: 2027-01-02_
