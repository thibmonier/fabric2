# Tâches — Sprint 5 (alertes et accueils)

> Statuts suivis dans `.bmad/sprint-status.yaml` (`to-do | in-progress | done | blocked`), jamais ici.

## Synthèse

| US | Titre | Points | Tâches | Heures |
|----|-------|--------|--------|--------|
| US-039 | Alimenter la carte « Facturation en retard » de l'accueil du directeur | 2 | 5 | 9,5h |
| US-016 | Moteur d'alertes et rouge automatique | 8 | 13 | 32h |
| US-017 | Accueil du chef de projet : alertes classées et expliquées | 8 | 10 | 23,5h |
| US-018 | Accueil du directeur : décisions à prendre | 5 | 7 | 16h |
| US-019 | Activité des 4 semaines suivantes et alertes de staffing | 5 | 8 | 18,5h |
| - | Tâches transverses | - | 8 | 19,5h |
| **Total** | | **28** | **51** | **119h** |

## US-039 : Alimenter la carte « Facturation en retard » de l'accueil du directeur (Epic EPIC-004, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-201 | [UX] | Maquette sombre de l'accueil du directeur et écarts admis | 3h | - |
| TASK-202 | [BE] | Requête FacturationEnRetard | 2,5h | - |
| TASK-203 | [FE-WEB] | Carte « Facturation en retard » alimentée | 1,5h | TASK-201, TASK-202 |
| TASK-204 | [TEST] | Behat de la carte Facturation en retard | 1,5h | TASK-203, TASK-193 |
| TASK-205 | [REV] | Revue DoD et fidélité US-039 | 1h | TASK-204 |

**Total estimé** : 9,5h

## US-016 : Moteur d'alertes et rouge automatique (Epic EPIC-004, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-206 | [DOC] | Règles du CDC §10, seuils par défaut et ADR du moteur | 2h | - |
| TASK-207 | [DB] | Alerte généralisée, seuils historisés et santé calculée | 2,5h | TASK-206, TASK-196 |
| TASK-208 | [BE] | Règles de dérive et de consommé supérieur au budget | 3,5h | TASK-206 |
| TASK-209 | [BE] | Règles du point manquant et du reste à faire non actualisé | 2,5h | TASK-208 |
| TASK-210 | [BE] | Évaluation d'un projet : ouvrir, faire évoluer, clore | 3h | TASK-207, TASK-208, TASK-209 |
| TASK-211 | [BE] | Recalcul déclenché après import et saisie, réessai et file d'échec | 3h | TASK-210 |
| TASK-212 | [BE] | Statut rouge imposé par le calcul dans l'enregistrement du point | 2h | TASK-210 |
| TASK-213 | [BE] | Statut calculé et liste des alertes dans l'API | 3h | TASK-210 |
| TASK-214 | [BE] | Lecture des messages en échec pour l'écran Imports | 2h | TASK-211 |
| TASK-215 | [FE-WEB] | File d'échec visible sur l'écran Imports | 1,5h | TASK-214 |
| TASK-216 | [FE-WEB] | Statut calculé (libellé et forme) sur la liste et la fiche | 3h | TASK-210 |
| TASK-217 | [TEST] | Behat rouge automatique, parité écran/API et Infection | 3h | TASK-212, TASK-213, TASK-215, TASK-216, TASK-193 |
| TASK-218 | [REV] | Revue DoD et fidélité US-016 | 1h | TASK-217 |

**Total estimé** : 32h

## US-017 : Accueil du chef de projet : alertes classées et expliquées (Epic EPIC-004, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-219 | [UX] | Maquette de la liste des alertes et du détail d'une alerte | 3h | - |
| TASK-220 | [DOC] | Écarts admis de l'accueil du chef de projet | 0,5h | - |
| TASK-221 | [BE] | Requête AlertesPrioritaires et explication | 3h | TASK-210 |
| TASK-222 | [BE] | DetailAlerte et liste complète paginée | 2,5h | TASK-221 |
| TASK-223 | [BE] | API GET /accueil et /alertes/{id} | 3h | TASK-222 |
| TASK-224 | [BE] | Jeu fictif : alertes du portrait de la maquette | 1,5h | - |
| TASK-225 | [FE-WEB] | Carte Alertes de l'accueil du chef de projet | 3h | TASK-220, TASK-221, TASK-216 |
| TASK-226 | [FE-WEB] | Page liste des alertes et détail d'une alerte | 3h | TASK-219, TASK-222 |
| TASK-227 | [TEST] | Behat accueil CP, parité écran/API, performance et requêtes SQL | 3h | TASK-223, TASK-225, TASK-226, TASK-224, TASK-193 |
| TASK-228 | [REV] | Revue DoD et fidélité US-017 | 1h | TASK-227 |

**Total estimé** : 23,5h

## US-018 : Accueil du directeur : décisions à prendre (Epic EPIC-004, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-229 | [DOC] | Écarts admis de l'accueil du directeur | 0,5h | TASK-201 |
| TASK-230 | [BE] | Requête DecisionsAPrendre | 3,5h | TASK-210 |
| TASK-231 | [BE] | Bloc décisions dans GET /api/v1/accueil du directeur | 2,5h | TASK-230, TASK-223 |
| TASK-232 | [FE-WEB] | Bloc Décisions à prendre de l'accueil du directeur | 4h | TASK-229, TASK-230, TASK-216, TASK-203 |
| TASK-233 | [FE-WEB] | Colonne « Ce qui est attendu de vous » et ligne « À surveiller » | 2h | TASK-232 |
| TASK-234 | [TEST] | Behat accueil du directeur, parité écran/API et droits CP | 2,5h | TASK-231, TASK-233, TASK-224, TASK-193 |
| TASK-235 | [REV] | Revue DoD et fidélité US-018 | 1h | TASK-234 |

**Total estimé** : 16h

## US-019 : Activité des 4 semaines suivantes et alertes de staffing (Epic EPIC-004, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-236 | [DOC] | Écarts admis de l'activité à 4 semaines | 0,5h | TASK-201 |
| TASK-237 | [BE] | Formule TauxIntercontrat et seuils d'alerte de staffing | 2,5h | TASK-207 |
| TASK-238 | [BE] | Requête ActiviteQuatreSemaines | 3h | TASK-237 |
| TASK-239 | [BE] | API GET /api/v1/bu/activite?semaines=4 | 2h | TASK-238 |
| TASK-240 | [FE-WEB] | Graphique en barres empilées avec tableau de données | 2,5h | - |
| TASK-241 | [FE-WEB] | Carte Staffing et ressources et KPI Intercontrat | 4h | TASK-236, TASK-239, TASK-240, TASK-232 |
| TASK-242 | [TEST] | Behat activité à 4 semaines et parité écran/API | 2,5h | TASK-241, TASK-193 |
| TASK-243 | [REV] | Revue DoD, fidélité US-019 et démonstration du sprint | 1,5h | TASK-242, TASK-235, TASK-228, TASK-218, TASK-205, TASK-200 |

**Total estimé** : 18,5h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-193 | [OPS] | Contextes Behat chargés par motif | 2,5h | - |
| TASK-194 | [OPS] | Alias des dépôts par #[AsAlias] | 3h | - |
| TASK-195 | [OPS] | schema_filter généré depuis les tables DBAL des modules | 2,5h | - |
| TASK-196 | [OPS] | Plages d'horodatage de migrations par lane et php -l après fusion | 3h | - |
| TASK-197 | [OPS] | Mesurer la durée de chaque étape de composer quality | 1,5h | - |
| TASK-198 | [OPS] | Paralléliser PHPUnit et Behat | 4h | TASK-197 |
| TASK-199 | [OPS] | composer quality sous 5 minutes et process-timeout sous 600 s | 2h | TASK-198, TASK-196 |
| TASK-200 | [REV] | Revue des 3 actions de la rétro du sprint 4 | 1h | TASK-193, TASK-194, TASK-195, TASK-196, TASK-199 |

**Total estimé** : 19,5h

## Graphe de dépendances

```mermaid
graph TD
    TASK-197 --> TASK-198
    TASK-198 --> TASK-199
    TASK-196 --> TASK-199
    TASK-193 --> TASK-200
    TASK-194 --> TASK-200
    TASK-195 --> TASK-200
    TASK-196 --> TASK-200
    TASK-199 --> TASK-200
    TASK-201 --> TASK-203
    TASK-202 --> TASK-203
    TASK-203 --> TASK-204
    TASK-193 --> TASK-204
    TASK-204 --> TASK-205
    TASK-206 --> TASK-207
    TASK-196 --> TASK-207
    TASK-206 --> TASK-208
    TASK-208 --> TASK-209
    TASK-207 --> TASK-210
    TASK-208 --> TASK-210
    TASK-209 --> TASK-210
    TASK-210 --> TASK-211
    TASK-210 --> TASK-212
    TASK-210 --> TASK-213
    TASK-211 --> TASK-214
    TASK-214 --> TASK-215
    TASK-210 --> TASK-216
    TASK-212 --> TASK-217
    TASK-213 --> TASK-217
    TASK-215 --> TASK-217
    TASK-216 --> TASK-217
    TASK-193 --> TASK-217
    TASK-217 --> TASK-218
    TASK-210 --> TASK-221
    TASK-221 --> TASK-222
    TASK-222 --> TASK-223
    TASK-220 --> TASK-225
    TASK-221 --> TASK-225
    TASK-216 --> TASK-225
    TASK-219 --> TASK-226
    TASK-222 --> TASK-226
    TASK-223 --> TASK-227
    TASK-225 --> TASK-227
    TASK-226 --> TASK-227
    TASK-224 --> TASK-227
    TASK-193 --> TASK-227
    TASK-227 --> TASK-228
    TASK-201 --> TASK-229
    TASK-210 --> TASK-230
    TASK-230 --> TASK-231
    TASK-223 --> TASK-231
    TASK-229 --> TASK-232
    TASK-230 --> TASK-232
    TASK-216 --> TASK-232
    TASK-203 --> TASK-232
    TASK-232 --> TASK-233
    TASK-231 --> TASK-234
    TASK-233 --> TASK-234
    TASK-224 --> TASK-234
    TASK-193 --> TASK-234
    TASK-234 --> TASK-235
    TASK-201 --> TASK-236
    TASK-207 --> TASK-237
    TASK-237 --> TASK-238
    TASK-238 --> TASK-239
    TASK-236 --> TASK-241
    TASK-239 --> TASK-241
    TASK-240 --> TASK-241
    TASK-232 --> TASK-241
    TASK-241 --> TASK-242
    TASK-193 --> TASK-242
    TASK-242 --> TASK-243
    TASK-235 --> TASK-243
    TASK-228 --> TASK-243
    TASK-218 --> TASK-243
    TASK-205 --> TASK-243
    TASK-200 --> TASK-243
```

Chemin critique : TASK-206 à 211 (moteur d'alertes, US-016) → US-017 (TASK-219 à 228). Les maquettes TASK-201 (accueil du directeur en sombre) et TASK-219 (liste et détail des alertes) doivent être validées par le PO avant leur intégration. US-039, US-018 et US-019 modifient l'accueil du directeur : fusion l'une après l'autre.

## Répartition par couche

| Type | Tâches | Heures |
|------|--------|--------|
| [OPS] | 7 | 18,5h |
| [UX] | 2 | 6h |
| [DB] | 1 | 2,5h |
| [BE] | 17 | 45h |
| [FE-WEB] | 9 | 24,5h |
| [TEST] | 5 | 12,5h |
| [DOC] | 4 | 3,5h |
| [REV] | 6 | 6,5h |

## Conventions

- ID `TASK-[NNN]`, taille 0,5 h à 8 h, un responsable par tâche, au plus 2 tâches en cours.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do | in-progress | done | blocked`.
- Une tâche est terminée quand ses critères de validation et sa DoD sont cochés.
