# Sprint 8 - Kanban Board

> **Vue générée** : régénérée depuis `.bmad/sprint-status.yaml` par `/bear-workflow:status --board`. Ne pas éditer à la main.
> **Sprint Goal**: Le chef de projet accuse réception d'une alerte ou la reporte, l'accueil reste utile quand rien n'est en alerte et l'administrateur est prévenu si le contrôle des alertes s'arrête ; le directeur dispose du dashboard Projets, de filtres sur les trois dashboards et d'un accueil dont chaque chiffre est celui de son dashboard ; la fiche projet suit trois risques majeurs, confronte staffing et reste à faire et détaille les temps ; les écarts de la démonstration du sprint 7 et les constats mineurs des audits sont corrigés.
> **Période**: 2027-01-04 → 2027-01-15

---

## to-do

| ID | US | Tâche | Estimation | Assigné |
|----|-----|-------|------------|---------|
| TASK-377 | transverse | Worktrees depuis la tête de la branche du sprint, fusion refusée sur base ancienne | 3h | @dev |
| TASK-378 | transverse | Comparaison à la maquette : porte de fin de lane | 3h | @dev |
| TASK-379 | transverse | Rapport d'audit en deux temps : constats au premier tiers du budget de tours | 2h | @dev |
| TASK-380 | transverse | Pré-clôture à mi-sprint : audits, mises à jour, optimisations, écarts aux maquettes | 4h | @dev |
| TASK-381 | transverse | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3h | @dev |
| TASK-382 | transverse | Pré-clôture finale avant la PR : audits, mises à jour, optimisations, écarts aux maquettes | 5h | @dev |
| TASK-383 | transverse | Revue des actions de la rétro du sprint 7 | 1h | @dev |
| TASK-384 | US-052 | État de sonde « refusé : facturation » | 2h | @dev |
| TASK-385 | US-052 | Non-régression de la sonde : états et absence de secret | 1,5h | @dev |
| TASK-386 | US-052 | Revue DoD US-052 | 0,5h | @dev |
| TASK-387 | US-043 | Consigner l'essai réel Anthropic réussi sur demo | 1h | @dev |
| TASK-388 | US-053 | Quatre lectures de seuils à l'horloge injectée (fin de `now()`) | 3h | @dev |
| TASK-389 | US-053 | Plafond de besoins par projet et ligne de `Marge.php` à 120 caractères | 2h | @dev |
| TASK-390 | US-053 | Écran Imports : confirmation et état « en cours » du lancement Float | 3h | @dev |
| TASK-391 | US-053 | Libellés d'intercontrat alignés avec leur fenêtre | 1,5h | @dev |
| TASK-392 | US-053 | Maquette de l'en-tête de la coque à 375 px | 1,5h | @dev |
| TASK-393 | US-053 | En-tête de la coque replié à 375 px | 3h | @dev |
| TASK-394 | US-053 | Finance : « Aucune donnée à afficher » pour l'administrateur et jeu fictif à plus de 4 clients | 2,5h | @dev |
| TASK-395 | US-053 | Behat et intégration des constats mineurs | 2h | @dev |
| TASK-396 | US-053 | Revue DoD et fidélité US-053 | 1h | @dev |
| TASK-397 | US-051 | Chiffres de la BU le 1er du mois : dernier mois avec des temps | 4h | @dev |
| TASK-398 | US-051 | « À traiter » et tableau des profils sur la même fenêtre nommée | 3h | @dev |
| TASK-399 | US-051 | Jours entiers dans la liste des projets | 1,5h | @dev |
| TASK-400 | US-051 | Poids des clients : barres à l'échelle de 100 % | 1,5h | @dev |
| TASK-401 | US-051 | Texte de masquage limité aux lignes de coût | 1,5h | @dev |
| TASK-402 | US-051 | Entrée « Staffing » sans projet consulté vers le premier projet du chef de projet | 2h | @dev |
| TASK-403 | US-051 | Behat des écarts de la démonstration du sprint 7 | 2h | @dev |
| TASK-404 | US-051 | Revue DoD, captures à 1 470 px et 375 px (US-051) | 1h | @dev |
| TASK-405 | US-056 | ADR-013 : contrôle périodique des alertes, report et surveillance | 2,5h | @dev |
| TASK-406 | US-056 | Table controle_alertes (migration lane B) | 1,5h | @dev |
| TASK-407 | US-056 | Contrôle de tous les projets et règle de retard de 24 heures | 4h | @dev |
| TASK-408 | US-056 | Planification horaire du contrôle des alertes | 2,5h | @dev |
| TASK-409 | US-056 | API GET /api/v1/alertes/controle et droit de lecture | 2h | @dev |
| TASK-410 | US-056 | Bandeau « contrôle en retard » sur l'accueil de l'administrateur | 2,5h | @dev |
| TASK-411 | US-056 | Behat du contrôle des alertes et parité écran/API | 2,5h | @dev |
| TASK-412 | US-056 | Revue DoD et fidélité US-056 | 1h | @dev |
| TASK-413 | US-054 | Maquettes « Accuser réception » et « Reporter » des alertes | 4h | @dev |
| TASK-414 | US-054 | Colonnes d'accusé de réception et de report sur alerte (migration lane B) | 2h | @dev |
| TASK-415 | US-054 | Domaine : accuser, reporter, lever le report | 4h | @dev |
| TASK-416 | US-054 | Commandes AccuserAlerte et ReporterAlerte, droit du chef de projet | 3,5h | @dev |
| TASK-417 | US-054 | Lectures : alertes reportées masquées, onglet « Reportées », accusées après les autres | 3h | @dev |
| TASK-418 | US-054 | API d'accusé de réception et de report des alertes | 2,5h | @dev |
| TASK-419 | US-054 | Boutons, formulaire de report et onglet « Reportées » | 4,5h | @dev |
| TASK-420 | US-054 | Jeu fictif : une alerte accusée, une reportée, une revenue | 1h | @dev |
| TASK-421 | US-054 | Behat accusé de réception et report, parité écran/API | 3,5h | @dev |
| TASK-422 | US-054 | Revue DoD et fidélité US-054 | 1h | @dev |
| TASK-423 | US-055 | Maquettes des accueils sans alerte et du bandeau de contrôle en retard | 3h | @dev |
| TASK-424 | US-055 | Prochaines échéances du périmètre et date du dernier contrôle | 3h | @dev |
| TASK-425 | US-055 | API d'accueil : prochaines échéances et dernier contrôle | 2h | @dev |
| TASK-426 | US-055 | Cartes « Aucune alerte » des accueils : échéances et dernier contrôle | 3h | @dev |
| TASK-427 | US-055 | Behat de l'accueil sans alerte et parité API | 2,5h | @dev |
| TASK-428 | US-055 | Revue DoD et fidélité US-055 | 1h | @dev |
| TASK-429 | US-057 | Maquettes sombre, mobile et états du dashboard Projets | 4h | @dev |
| TASK-430 | US-057 | Compléter l'ADR-012 : formules du dashboard Projets et règle de cohérence accueil / dashboards | 2h | @dev |
| TASK-431 | US-057 | Formules pures du dashboard Projets | 4h | @dev |
| TASK-432 | US-057 | Lecture DBAL du dashboard Projets (santé, dérive, marge, liste) | 5h | @dev |
| TASK-433 | US-057 | Requête ConsulterDashboardProjets, droit du directeur et masquage des coûts | 3,5h | @dev |
| TASK-434 | US-057 | API GET /api/v1/bu/projets | 2,5h | @dev |
| TASK-435 | US-057 | Section « Dashboards » du menu du directeur | 1,5h | @dev |
| TASK-436 | US-057 | Dashboard Projets : tuiles, graphique de dérive et tableau des projets actifs | 4,5h | @dev |
| TASK-437 | US-057 | Composant Graphique : type « nuage » pour la marge selon la dérive | 4,5h | @dev |
| TASK-438 | US-057 | Jeu fictif : douze projets actifs, trois critiques, deux types de contrat | 2h | @dev |
| TASK-439 | US-057 | Behat « Dashboard Projets », parité écran/API et performance | 4h | @dev |
| TASK-440 | US-057 | Revue DoD et fidélité US-057 | 1h | @dev |
| TASK-441 | US-058 | Maquette de la barre de filtres commune aux trois dashboards | 2,5h | @dev |
| TASK-442 | US-058 | Filtres communs : FiltresDashboard (listes fermées, paramètres d'adresse) | 3h | @dev |
| TASK-443 | US-058 | Filtres client, type et chef de projet dans les trois lectures DBAL | 4h | @dev |
| TASK-444 | US-058 | Paramètres de filtre des API des trois dashboards | 2h | @dev |
| TASK-445 | US-058 | Barre de filtres commune (Live Component) sur les trois dashboards | 5h | @dev |
| TASK-446 | US-058 | Behat des filtres, cohérence totaux / graphiques et parité écran/API | 4h | @dev |
| TASK-447 | US-058 | Revue DoD et fidélité US-058 | 1h | @dev |
| TASK-448 | US-059 | Inventaire des chiffres de l'accueil et test de cohérence écrit d'abord | 2,5h | @dev |
| TASK-449 | US-059 | L'accueil du directeur lit les handlers des dashboards | 4h | @dev |
| TASK-450 | US-059 | Tuiles de l'accueil du directeur : lien vers leur dashboard | 2,5h | @dev |
| TASK-451 | US-059 | Behat de cohérence accueil / dashboards | 3h | @dev |
| TASK-452 | US-059 | Revue DoD et fidélité US-059 | 1h | @dev |
| TASK-453 | US-060 | Maquettes des risques majeurs et des actions échues du point hebdomadaire | 4h | @dev |
| TASK-454 | US-060 | Table risque (migration lane D) | 2h | @dev |
| TASK-455 | US-060 | Domaine Risque, plafond de trois et action échue | 4h | @dev |
| TASK-456 | US-060 | Commandes DeclarerRisque, ModifierRisque, CloreRisque et ListerRisques | 4h | @dev |
| TASK-457 | US-060 | Point hebdomadaire : actions de risque échues en tête | 3,5h | @dev |
| TASK-458 | US-060 | API des risques d'un projet | 3h | @dev |
| TASK-459 | US-060 | Carte « Risques majeurs » et formulaire sur la fiche projet | 4,5h | @dev |
| TASK-460 | US-060 | Bandeau des actions de risque échues en tête du point hebdomadaire | 3h | @dev |
| TASK-461 | US-060 | Jeu fictif : risques sur trois projets dont une action échue | 1,5h | @dev |
| TASK-462 | US-060 | Behat des risques majeurs, de l'action échue en tête du point et parité API | 4h | @dev |
| TASK-463 | US-060 | Revue DoD et fidélité US-060 | 1h | @dev |
| TASK-464 | US-061 | Maquette de la confrontation du staffing prévu et du reste à faire | 3h | @dev |
| TASK-465 | US-061 | Formule pure : écart staffing / reste à faire et date de fin résultante | 3,5h | @dev |
| TASK-466 | US-061 | Lecture du cumul d'affectations du projet sur 26 semaines et API | 4h | @dev |
| TASK-467 | US-061 | Carte de confrontation sur le staffing du projet et rappel sur la fiche | 4h | @dev |
| TASK-468 | US-061 | Jeu fictif : un projet couvert, un insuffisamment couvert, un sans reste à faire | 1h | @dev |
| TASK-469 | US-061 | Behat de la confrontation staffing / reste à faire et parité API | 3h | @dev |
| TASK-470 | US-061 | Revue DoD et fidélité US-061 | 1h | @dev |
| TASK-471 | US-062 | Maquettes du détail des temps du projet | 4h | @dev |
| TASK-472 | US-062 | Domaine : regroupement des temps et temps non saisis | 3h | @dev |
| TASK-473 | US-062 | Lecture DBAL des temps par semaine, personne, profil et lot | 4h | @dev |
| TASK-474 | US-062 | Requête ConsulterTemps, droit du projet et API | 3h | @dev |
| TASK-475 | US-062 | Sous-écran « Temps » de la fiche projet | 5h | @dev |
| TASK-476 | US-062 | Jeu fictif : temps par personne et une semaine non saisie | 1h | @dev |
| TASK-477 | US-062 | Behat du détail des temps et parité écran/API | 3,5h | @dev |
| TASK-478 | US-062 | Revue DoD et fidélité US-062 | 1h | @dev |
| TASK-479 | transverse | Démonstration du sprint sur demo après merge | 3h | @dev |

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

- **Tâches** : 103 au total | 0 terminées (0%)
- **Heures** : 278,5h estimées | 0h passées | 278,5h restantes
- **Vélocité prévue** : 37 points engagés (capacité 40)

## User Stories du Sprint

| US | Points | Statut | Tasks | Progression |
|----|--------|--------|-------|-------------|
| US-051 | 3 | ready-for-dev | 8 | 0/8 |
| US-052 | 1 | ready-for-dev | 3 | 0/3 |
| US-053 | 2 | ready-for-dev | 9 | 0/9 |
| US-043 | 3 | ready-for-dev | 1 | 0/1 |
| US-054 | 3 | ready-for-dev | 10 | 0/10 |
| US-055 | 2 | ready-for-dev | 6 | 0/6 |
| US-056 | 2 | ready-for-dev | 8 | 0/8 |
| US-057 | 5 | ready-for-dev | 12 | 0/12 |
| US-058 | 3 | ready-for-dev | 7 | 0/7 |
| US-059 | 2 | ready-for-dev | 5 | 0/5 |
| US-060 | 5 | ready-for-dev | 11 | 0/11 |
| US-061 | 3 | ready-for-dev | 7 | 0/7 |
| US-062 | 3 | ready-for-dev | 8 | 0/8 |

_Dernière génération: 2027-01-01_
