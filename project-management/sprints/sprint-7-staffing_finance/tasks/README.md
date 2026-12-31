# Tâches — Sprint 7 (Staffing et finance)

> Statuts suivis dans `.bmad/sprint-status.yaml` (`to-do | in-progress | done | blocked`), jamais ici.

## Synthèse

| US | Titre | Points | Tâches | Heures |
|----|-------|--------|--------|--------|
| US-042 | Corriger les écarts de la démonstration du sprint 6 | 2 | 5 | 10h |
| US-043 | Confronter Float et l'IA à la réalité de demo | 3 | 6 | 14,5h |
| US-044 | Sous-lignes des tuiles de la BU | 2 | 5 | 12h |
| US-045 | Montant de la marge à terminaison sur la fiche projet | 1 | 4 | 5h |
| US-046 | Écran « Staffing et ressources » du directeur | 6 | 13 | 41h |
| US-047 | Déclarer un besoin de staffing sur un projet | 3 | 9 | 22,5h |
| US-048 | Écran « Finance » du directeur | 4 | 9 | 28,5h |
| US-049 | Refactoriser les indicateurs de la BU selon l'OCP | 3 | 6 | 15h |
| US-050 | Port de lecture des collaborateurs et statut unique | 2 | 4 | 9h |
| - | Tâches transverses | - | 8 | 25,5h |
| **Total** | | **26** | **69** | **183h** |

## US-042 : Corriger les écarts de la démonstration du sprint 6 (Epic EPIC-005, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-334 | [FE-WEB] | Jours entiers dans les alertes de l'accueil du chef de projet | 2h | TASK-310 |
| TASK-335 | [FE-WEB] | Lien « Point hebdomadaire » du menu vers le point à faire | 3h | - |
| TASK-336 | [BE] | Jeu fictif : aucun point de la semaine pour les 3 projets de Camille | 2,5h | - |
| TASK-337 | [TEST] | Behat des écarts de la démonstration du sprint 6 | 1,5h | TASK-334, TASK-335, TASK-336 |
| TASK-338 | [REV] | Revue DoD et capture à 1 470 px et 375 px (US-042) | 1h | TASK-337, TASK-310 |

**Total estimé** : 10h

## US-043 : Confronter Float et l'IA à la réalité de demo (Epic EPIC-006, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-339 | [DOC] | Contrat de l'API Float confronté à sa documentation publique | 3h | - |
| TASK-340 | [BE] | Jeu Float simulé et correspondances alignés sur les clés de demo | 3h | - |
| TASK-341 | [BE] | Commutateur `FLOAT_ACTIF` : simulation tant que le connecteur réel n'est pas activé | 1,5h | - |
| TASK-342 | [BE] | Commande `app:verifier-connecteurs` (sonde en lecture seule) | 3h | TASK-339 |
| TASK-343 | [TEST] | Behat de l'import Float sans anomalie et de la sonde | 2h | TASK-340, TASK-342 |
| TASK-344 | [REV] | Revue DoD US-043 et essai réel sur demo | 2h | TASK-343 |

**Total estimé** : 14,5h

## US-044 : Sous-lignes des tuiles de la BU (Epic EPIC-004, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-325 | [BE] | Lecture du prévu du mois et des personnes sans mission | 4h | TASK-322 |
| TASK-326 | [BE] | Sous-lignes dans les stratégies facturation et intercontrat, et dans l'API | 3h | TASK-325, TASK-320 |
| TASK-327 | [FE-WEB] | Sous-lignes affichées sur les tuiles et le détail | 2h | TASK-326 |
| TASK-328 | [TEST] | Behat des sous-lignes et parité écran/API | 2h | TASK-327 |
| TASK-329 | [REV] | Revue DoD et fidélité US-044 | 1h | TASK-328, TASK-310 |

**Total estimé** : 12h

## US-045 : Montant de la marge à terminaison sur la fiche projet (Epic EPIC-002, 1 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-330 | [BE] | Montant de la marge à terminaison dans les indicateurs (écran et API) | 2h | - |
| TASK-331 | [FE-WEB] | Ligne « Marge à terminaison » : montant puis pourcentage | 1h | TASK-330, TASK-310 |
| TASK-332 | [TEST] | Behat de la marge à terminaison et parité API | 1,5h | TASK-331 |
| TASK-333 | [REV] | Revue DoD et fidélité US-045 | 0,5h | TASK-332 |

**Total estimé** : 5h

## US-046 : Écran « Staffing et ressources » du directeur (Epic EPIC-004, 6 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-345 | [UX] | Maquettes sombre et mobile de « Staffing et ressources » | 4h | - |
| TASK-346 | [DOC] | ADR-012 : formules du staffing, de la finance et périmètre des écrans | 2,5h | - |
| TASK-347 | [DB] | Index des lectures hebdomadaires et seuils du staffing (migration lane C) | 1,5h | TASK-346 |
| TASK-348 | [BE] | Formules pures : capacité, charge, taux d'occupation, personnes à traiter | 4h | TASK-346 |
| TASK-349 | [BE] | Lecture DBAL des ressources sur l'horizon (charge, capacité, personnes) | 5h | TASK-347, TASK-348 |
| TASK-350 | [BE] | Requête ConsulterRessources, droit du directeur et filtres | 4h | TASK-349 |
| TASK-351 | [BE] | API GET /api/v1/bu/staffing | 2,5h | TASK-350 |
| TASK-352 | [FE-WEB] | Entrée « Staffing et ressources » du menu | 1,5h | - |
| TASK-353 | [FE-WEB] | Écran « Staffing et ressources » : tuiles, filtres et graphique | 4,5h | TASK-345, TASK-350, TASK-352 |
| TASK-354 | [FE-WEB] | Écran « Staffing et ressources » : personnes à traiter, profils et actions attendues | 4h | TASK-353 |
| TASK-355 | [BE] | Jeu fictif : affectations provisoires, congés, personnes libres et surchargées | 2,5h | TASK-347 |
| TASK-356 | [TEST] | Behat « Staffing et ressources », parité écran/API et performance | 4h | TASK-351, TASK-354, TASK-355 |
| TASK-357 | [REV] | Revue DoD et fidélité US-046 | 1h | TASK-356, TASK-310 |

**Total estimé** : 41h

## US-047 : Déclarer un besoin de staffing sur un projet (Epic EPIC-002, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-358 | [UX] | Maquette du formulaire de déclaration d'un besoin | 2h | - |
| TASK-359 | [DB] | Table besoin (migration lane C) | 1,5h | TASK-346 |
| TASK-360 | [BE] | Domaine Besoin et DeclarerBesoin (validation, droits) | 4h | TASK-359 |
| TASK-361 | [BE] | Besoin non couvert : besoin déclaré moins affecté, par projet et par profil | 3h | TASK-360 |
| TASK-362 | [BE] | API des besoins d'un projet | 2,5h | TASK-360 |
| TASK-363 | [FE-WEB] | Ligne « Besoin » et formulaire sur le staffing du projet | 4h | TASK-358, TASK-361, TASK-362 |
| TASK-364 | [BE] | Jeu fictif : besoins déclarés sur trois projets | 1,5h | TASK-359 |
| TASK-365 | [TEST] | Behat de la déclaration d'un besoin et parité écran/API | 3h | TASK-363, TASK-364 |
| TASK-366 | [REV] | Revue DoD et fidélité US-047 | 1h | TASK-365, TASK-310 |

**Total estimé** : 22,5h

## US-048 : Écran « Finance » du directeur (Epic EPIC-004, 4 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-367 | [UX] | Maquettes sombre et mobile de « Finance » | 4h | - |
| TASK-368 | [BE] | Lecture DBAL de la finance : 12 mois, par client et par projet | 5h | TASK-346, TASK-322 |
| TASK-369 | [BE] | Requête ConsulterFinance, droit du directeur et masquage des coûts | 3,5h | TASK-368 |
| TASK-370 | [BE] | API GET /api/v1/bu/finance | 2,5h | TASK-369 |
| TASK-371 | [FE-WEB] | Entrée « Finance » du menu et route de l'écran | 1h | TASK-352 |
| TASK-372 | [FE-WEB] | Écran « Finance » : tuiles, filtres et graphiques sur 12 mois | 4,5h | TASK-367, TASK-369, TASK-371 |
| TASK-373 | [FE-WEB] | Écran « Finance » : tableau marge et facturation par projet | 3,5h | TASK-372 |
| TASK-374 | [TEST] | Behat « Finance », parité écran/API et performance | 3,5h | TASK-370, TASK-373 |
| TASK-375 | [REV] | Revue DoD et fidélité US-048 | 1h | TASK-374, TASK-310 |

**Total estimé** : 28,5h

## US-049 : Refactoriser les indicateurs de la BU selon l'OCP (Epic EPIC-004, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-319 | [TEST] | Tests de caractérisation des chiffres de la BU avant refactorisation | 2,5h | - |
| TASK-320 | [BE] | Interface `Indicateur` et une stratégie par indicateur de la BU | 5h | TASK-319 |
| TASK-321 | [BE] | Découper `ChiffreBuVue` (246 lignes) et `MoisChiffres` | 3h | TASK-320 |
| TASK-322 | [BE] | Raccourcir `DbalChiffresBuLecture::chiffres` et séparer les requêtes | 2,5h | TASK-320 |
| TASK-323 | [TEST] | Non-régression Behat des chiffres de la BU et mutation | 1,5h | TASK-321, TASK-322 |
| TASK-324 | [REV] | Revue DoD US-049 | 0,5h | TASK-323 |

**Total estimé** : 15h

## US-050 : Port de lecture des collaborateurs et statut unique (Epic EPIC-004, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-315 | [BE] | Fusion de `Statut` et `StatutCalcule` en un seul type | 4h | - |
| TASK-316 | [BE] | Port de lecture des personnes connues, sans SQL sur `collaborateur` | 3h | - |
| TASK-317 | [TEST] | Non-régression : santé, synthèse IA et couches | 1,5h | TASK-315, TASK-316 |
| TASK-318 | [REV] | Revue DoD US-050 | 0,5h | TASK-317 |

**Total estimé** : 9h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-308 | [OPS] | CHANGELOG en fragments assemblés en fin de sprint | 3h | - |
| TASK-309 | [OPS] | Vérification complète après chaque fusion de lane | 2,5h | - |
| TASK-310 | [OPS] | Comparaison écran / maquette dans chaque lane (Playwright) | 4h | - |
| TASK-311 | [OPS] | Pré-clôture à mi-sprint : audits, mises à jour, écarts aux maquettes | 4h | TASK-344, TASK-324, TASK-318 |
| TASK-312 | [OPS] | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3h | TASK-310, TASK-329, TASK-333, TASK-357, TASK-366, TASK-375 |
| TASK-313 | [OPS] | Pré-clôture finale avant la PR : audits, mises à jour, écarts aux maquettes | 5h | TASK-311, TASK-312, TASK-329, TASK-333, TASK-357, TASK-366, TASK-375 |
| TASK-314 | [REV] | Revue des actions de la rétro du sprint 6 | 1h | TASK-308, TASK-309, TASK-310, TASK-313 |
| TASK-376 | [REV] | Démonstration du sprint sur demo après merge | 3h | TASK-313, TASK-314, TASK-338, TASK-344, TASK-329, TASK-333, TASK-357, TASK-366, TASK-375, TASK-324, TASK-318, TASK-308 |

**Total estimé** : 25,5h

## Graphe de dépendances

```mermaid
graph TD
    TASK-344 --> TASK-311
    TASK-324 --> TASK-311
    TASK-318 --> TASK-311
    TASK-310 --> TASK-312
    TASK-329 --> TASK-312
    TASK-333 --> TASK-312
    TASK-357 --> TASK-312
    TASK-366 --> TASK-312
    TASK-375 --> TASK-312
    TASK-311 --> TASK-313
    TASK-312 --> TASK-313
    TASK-329 --> TASK-313
    TASK-333 --> TASK-313
    TASK-357 --> TASK-313
    TASK-366 --> TASK-313
    TASK-375 --> TASK-313
    TASK-308 --> TASK-314
    TASK-309 --> TASK-314
    TASK-310 --> TASK-314
    TASK-313 --> TASK-314
    TASK-315 --> TASK-317
    TASK-316 --> TASK-317
    TASK-317 --> TASK-318
    TASK-319 --> TASK-320
    TASK-320 --> TASK-321
    TASK-320 --> TASK-322
    TASK-321 --> TASK-323
    TASK-322 --> TASK-323
    TASK-323 --> TASK-324
    TASK-322 --> TASK-325
    TASK-325 --> TASK-326
    TASK-320 --> TASK-326
    TASK-326 --> TASK-327
    TASK-327 --> TASK-328
    TASK-328 --> TASK-329
    TASK-310 --> TASK-329
    TASK-330 --> TASK-331
    TASK-310 --> TASK-331
    TASK-331 --> TASK-332
    TASK-332 --> TASK-333
    TASK-310 --> TASK-334
    TASK-334 --> TASK-337
    TASK-335 --> TASK-337
    TASK-336 --> TASK-337
    TASK-337 --> TASK-338
    TASK-310 --> TASK-338
    TASK-339 --> TASK-342
    TASK-340 --> TASK-343
    TASK-342 --> TASK-343
    TASK-343 --> TASK-344
    TASK-346 --> TASK-347
    TASK-346 --> TASK-348
    TASK-347 --> TASK-349
    TASK-348 --> TASK-349
    TASK-349 --> TASK-350
    TASK-350 --> TASK-351
    TASK-345 --> TASK-353
    TASK-350 --> TASK-353
    TASK-352 --> TASK-353
    TASK-353 --> TASK-354
    TASK-347 --> TASK-355
    TASK-351 --> TASK-356
    TASK-354 --> TASK-356
    TASK-355 --> TASK-356
    TASK-356 --> TASK-357
    TASK-310 --> TASK-357
    TASK-346 --> TASK-359
    TASK-359 --> TASK-360
    TASK-360 --> TASK-361
    TASK-360 --> TASK-362
    TASK-358 --> TASK-363
    TASK-361 --> TASK-363
    TASK-362 --> TASK-363
    TASK-359 --> TASK-364
    TASK-363 --> TASK-365
    TASK-364 --> TASK-365
    TASK-365 --> TASK-366
    TASK-310 --> TASK-366
    TASK-346 --> TASK-368
    TASK-322 --> TASK-368
    TASK-368 --> TASK-369
    TASK-369 --> TASK-370
    TASK-352 --> TASK-371
    TASK-367 --> TASK-372
    TASK-369 --> TASK-372
    TASK-371 --> TASK-372
    TASK-372 --> TASK-373
    TASK-370 --> TASK-374
    TASK-373 --> TASK-374
    TASK-374 --> TASK-375
    TASK-310 --> TASK-375
    TASK-313 --> TASK-376
    TASK-314 --> TASK-376
    TASK-338 --> TASK-376
    TASK-344 --> TASK-376
    TASK-329 --> TASK-376
    TASK-333 --> TASK-376
    TASK-357 --> TASK-376
    TASK-366 --> TASK-376
    TASK-375 --> TASK-376
    TASK-324 --> TASK-376
    TASK-318 --> TASK-376
    TASK-308 --> TASK-376
```

Chemin critique : US-050 (fusion de `Statut` et `StatutCalcule`, 38 fichiers) passe seule le jour 1, avant les lanes. Puis US-046 et US-047 (staffing, ~63 h) dans une même lane. Les maquettes sombre et mobile de Staffing et Finance et le formulaire de besoin doivent être validés par le PO avant leur intégration. Fichiers partagés à risque : menu latéral, jeu fictif, `docs/openapi.json`.

## Répartition par couche

| Type | Tâches | Heures |
|------|--------|--------|
| [OPS] | 6 | 21,5h |
| [UX] | 3 | 10h |
| [DB] | 2 | 3h |
| [BE] | 24 | 76,5h |
| [FE-WEB] | 11 | 31h |
| [TEST] | 10 | 23h |
| [DOC] | 2 | 5,5h |
| [REV] | 11 | 12,5h |

## Conventions

- ID `TASK-[NNN]`, taille 0,5 h à 8 h, un responsable par tâche, au plus 2 tâches en cours.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do | in-progress | done | blocked`.
- Une tâche est terminée quand ses critères de validation et sa DoD sont cochés.
