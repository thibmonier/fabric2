# Sprint 5 - Kanban Board

> **Vue générée** : régénérée depuis `.bmad/sprint-status.yaml` par `/bear-workflow:status --board`. Ne pas éditer à la main.
> **Sprint Goal**: Chaque profil arrive sur un accueil qui montre ses alertes expliquées ou ses décisions à prendre, avec le rouge automatique, l'activité des 4 semaines et la facturation en retard ; les fichiers d'agrégation sont découpés par module et la suite de qualité tient sous 5 minutes.
> **Période**: 2026-12-29 → 2027-01-08

---

## to-do

| ID | US | Tâche | Estimation | Assigné |
|----|-----|-------|------------|---------|
| TASK-193 | transverse | Contextes Behat chargés par motif | 2,5h | @dev |
| TASK-194 | transverse | Alias des dépôts par #[AsAlias] | 3h | @dev |
| TASK-195 | transverse | schema_filter généré depuis les tables DBAL des modules | 2,5h | @dev |
| TASK-196 | transverse | Plages d'horodatage de migrations par lane et php -l après fusion | 3h | @dev |
| TASK-197 | transverse | Mesurer la durée de chaque étape de composer quality | 1,5h | @dev |
| TASK-198 | transverse | Paralléliser PHPUnit et Behat | 4h | @dev |
| TASK-199 | transverse | composer quality sous 5 minutes et process-timeout sous 600 s | 2h | @dev |
| TASK-200 | transverse | Revue des 3 actions de la rétro du sprint 4 | 1h | @dev |
| TASK-201 | US-039 | Maquette sombre de l'accueil du directeur et écarts admis | 3h | @dev |
| TASK-202 | US-039 | Requête FacturationEnRetard | 2,5h | @dev |
| TASK-203 | US-039 | Carte « Facturation en retard » alimentée | 1,5h | @dev |
| TASK-204 | US-039 | Behat de la carte Facturation en retard | 1,5h | @dev |
| TASK-205 | US-039 | Revue DoD et fidélité US-039 | 1h | @dev |
| TASK-206 | US-016 | Règles du CDC §10, seuils par défaut et ADR du moteur | 2h | @dev |
| TASK-207 | US-016 | Alerte généralisée, seuils historisés et santé calculée | 2,5h | @dev |
| TASK-208 | US-016 | Règles de dérive et de consommé supérieur au budget | 3,5h | @dev |
| TASK-209 | US-016 | Règles du point manquant et du reste à faire non actualisé | 2,5h | @dev |
| TASK-210 | US-016 | Évaluation d'un projet : ouvrir, faire évoluer, clore | 3h | @dev |
| TASK-211 | US-016 | Recalcul déclenché après import et saisie, réessai et file d'échec | 3h | @dev |
| TASK-212 | US-016 | Statut rouge imposé par le calcul dans l'enregistrement du point | 2h | @dev |
| TASK-213 | US-016 | Statut calculé et liste des alertes dans l'API | 3h | @dev |
| TASK-214 | US-016 | Lecture des messages en échec pour l'écran Imports | 2h | @dev |
| TASK-215 | US-016 | File d'échec visible sur l'écran Imports | 1,5h | @dev |
| TASK-216 | US-016 | Statut calculé (libellé et forme) sur la liste et la fiche | 3h | @dev |
| TASK-217 | US-016 | Behat rouge automatique, parité écran/API et Infection | 3h | @dev |
| TASK-218 | US-016 | Revue DoD et fidélité US-016 | 1h | @dev |
| TASK-219 | US-017 | Maquette de la liste des alertes et du détail d'une alerte | 3h | @dev |
| TASK-220 | US-017 | Écarts admis de l'accueil du chef de projet | 0,5h | @dev |
| TASK-221 | US-017 | Requête AlertesPrioritaires et explication | 3h | @dev |
| TASK-222 | US-017 | DetailAlerte et liste complète paginée | 2,5h | @dev |
| TASK-223 | US-017 | API GET /accueil et /alertes/{id} | 3h | @dev |
| TASK-224 | US-017 | Jeu fictif : alertes du portrait de la maquette | 1,5h | @dev |
| TASK-225 | US-017 | Carte Alertes de l'accueil du chef de projet | 3h | @dev |
| TASK-226 | US-017 | Page liste des alertes et détail d'une alerte | 3h | @dev |
| TASK-227 | US-017 | Behat accueil CP, parité écran/API, performance et requêtes SQL | 3h | @dev |
| TASK-228 | US-017 | Revue DoD et fidélité US-017 | 1h | @dev |
| TASK-229 | US-018 | Écarts admis de l'accueil du directeur | 0,5h | @dev |
| TASK-230 | US-018 | Requête DecisionsAPrendre | 3,5h | @dev |
| TASK-231 | US-018 | Bloc décisions dans GET /api/v1/accueil du directeur | 2,5h | @dev |
| TASK-232 | US-018 | Bloc Décisions à prendre de l'accueil du directeur | 4h | @dev |
| TASK-233 | US-018 | Colonne « Ce qui est attendu de vous » et ligne « À surveiller » | 2h | @dev |
| TASK-234 | US-018 | Behat accueil du directeur, parité écran/API et droits CP | 2,5h | @dev |
| TASK-235 | US-018 | Revue DoD et fidélité US-018 | 1h | @dev |
| TASK-236 | US-019 | Écarts admis de l'activité à 4 semaines | 0,5h | @dev |
| TASK-237 | US-019 | Formule TauxIntercontrat et seuils d'alerte de staffing | 2,5h | @dev |
| TASK-238 | US-019 | Requête ActiviteQuatreSemaines | 3h | @dev |
| TASK-239 | US-019 | API GET /api/v1/bu/activite?semaines=4 | 2h | @dev |
| TASK-240 | US-019 | Graphique en barres empilées avec tableau de données | 2,5h | @dev |
| TASK-241 | US-019 | Carte Staffing et ressources et KPI Intercontrat | 4h | @dev |
| TASK-242 | US-019 | Behat activité à 4 semaines et parité écran/API | 2,5h | @dev |
| TASK-243 | US-019 | Revue DoD, fidélité US-019 et démonstration du sprint | 1,5h | @dev |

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

- **Tâches** : 51 au total | 0 terminées (0%)
- **Heures** : 119h estimées | 0h passées | 119h restantes
- **Vélocité prévue** : 28 points engagés (capacité 40)

## User Stories du Sprint

| US | Points | Statut | Tasks | Progression |
|----|--------|--------|-------|-------------|
| US-039 | 2 | ready-for-dev | 5 | 0/5 |
| US-016 | 8 | ready-for-dev | 13 | 0/13 |
| US-017 | 8 | ready-for-dev | 10 | 0/10 |
| US-018 | 5 | ready-for-dev | 7 | 0/7 |
| US-019 | 5 | ready-for-dev | 8 | 0/8 |

_Dernière génération: 2026-12-29_
