# Tâches — Sprint 6 (BU et P1)

> Statuts suivis dans `.bmad/sprint-status.yaml` (`to-do | in-progress | done | blocked`), jamais ici.

## Synthèse

| US | Titre | Points | Tâches | Heures |
|----|-------|--------|--------|--------|
| US-041 | Corriger les écarts de la démonstration du sprint 5 | 2 | 6 | 11h |
| US-040 | Fiche projet alignée sur la maquette, sous-écrans dédiés | 8 | 11 | 31,5h |
| US-020 | Chiffres de pilotage de la BU | 8 | 12 | 34h |
| US-023 | Fraîcheur des données par source | 2 | 6 | 11h |
| US-024 | Connecteur Float en lecture seule | 5 | 9 | 22h |
| US-025 | Proposition de synthèse IA du point hebdomadaire | 5 | 10 | 23h |
| - | Tâches transverses | - | 7 | 21,5h |
| **Total** | | **30** | **61** | **154h** |

## US-041 : Corriger les écarts de la démonstration du sprint 5 (Epic EPIC-005, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-253 | [FE-WEB] | Infobulle et totaux du graphique d'activité | 2,5h | - |
| TASK-254 | [FE-WEB] | Badge de la carte Facturation en retard dans la carte à 1 470 px | 1,5h | TASK-248 |
| TASK-255 | [BE] | Variation et tendance dans les décisions à prendre | 3h | - |
| TASK-256 | [FE-WEB] | Colonnes « Cette semaine » et « 8 semaines » alimentées | 1,5h | TASK-255 |
| TASK-257 | [TEST] | Behat des trois écarts de la démonstration | 1,5h | TASK-253, TASK-254, TASK-256 |
| TASK-258 | [REV] | Revue DoD et capture à 1 470 px et 375 px (US-041) | 1h | TASK-257 |

**Total estimé** : 11h

## US-040 : Fiche projet alignée sur la maquette, sous-écrans dédiés (Epic EPIC-005, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-259 | [DOC] | Plan des écrans de la fiche projet et écarts admis | 1,5h | - |
| TASK-260 | [BE] | Indicateur « Facturé » alimenté par l'échéancier (écran et API) | 3h | TASK-259 |
| TASK-261 | [FE-WEB] | Fiche projet réordonnée selon la maquette | 4h | TASK-259, TASK-260 |
| TASK-262 | [FE-WEB] | Contrôleur des sous-écrans de la fiche, droits et fil d'Ariane | 3h | TASK-259 |
| TASK-263 | [FE-WEB] | Sous-écran « Reste à faire » et son historique | 4h | TASK-262, TASK-261 |
| TASK-264 | [FE-WEB] | Sous-écran « Notes et décisions » | 2,5h | TASK-262, TASK-261 |
| TASK-265 | [FE-WEB] | Sous-écran « Échéancier » | 3h | TASK-262, TASK-261 |
| TASK-266 | [FE-WEB] | Sous-écran « Staffing » | 3h | TASK-262, TASK-261 |
| TASK-267 | [FE-WEB] | Sous-écran « Arbitrage » | 2,5h | TASK-262, TASK-261 |
| TASK-268 | [TEST] | Behat de la fiche et des sous-écrans, parité écran/API | 4h | TASK-263, TASK-264, TASK-265, TASK-266, TASK-267 |
| TASK-269 | [REV] | Revue DoD et fidélité US-040 | 1h | TASK-268 |

**Total estimé** : 31,5h

## US-020 : Chiffres de pilotage de la BU (Epic EPIC-004, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-270 | [UX] | Maquette du bloc « Chiffres de la BU » et du détail d'un chiffre | 3h | - |
| TASK-271 | [DOC] | Formules du CDC §10, cibles et mois de référence ; ADR-009 | 1,5h | - |
| TASK-272 | [DB] | Cibles de la BU en base (migration lane B) | 1,5h | TASK-271 |
| TASK-273 | [BE] | Formules pures : TACE, CA produit, TJM réalisé, carnet, marge de la BU | 4,5h | TASK-271 |
| TASK-274 | [BE] | Lecture DBAL des chiffres mensuels sur 6 mois | 4,5h | TASK-272, TASK-273 |
| TASK-275 | [BE] | Requête ChiffresBu, droits du directeur et masquage des coûts | 3,5h | TASK-274 |
| TASK-276 | [BE] | API GET /api/v1/bu/chiffres?mois= | 2,5h | TASK-275 |
| TASK-277 | [BE] | Jeu fictif : 6 mois de temps, contrats et échéances | 2h | TASK-272 |
| TASK-278 | [FE-WEB] | Bloc « Chiffres de la BU » de l'accueil du directeur | 3,5h | TASK-270, TASK-275, TASK-258 |
| TASK-279 | [FE-WEB] | Détail d'un chiffre : tendance sur 6 mois et formule | 3,5h | TASK-270, TASK-275, TASK-278 |
| TASK-280 | [TEST] | Behat chiffres de la BU, parité écran/API et performance | 3h | TASK-276, TASK-279, TASK-277 |
| TASK-281 | [REV] | Revue DoD et fidélité US-020 | 1h | TASK-280 |

**Total estimé** : 34h

## US-023 : Fraîcheur des données par source (Epic EPIC-006, 2 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-282 | [UX] | Maquette de la mention de fraîcheur par source | 1,5h | - |
| TASK-283 | [BE] | Dernier import appliqué par source et seuil d'ancienneté | 2,5h | - |
| TASK-284 | [BE] | API GET /api/v1/sources/fraicheur | 1,5h | TASK-283 |
| TASK-285 | [FE-WEB] | Mention de fraîcheur par source sur les écrans de chiffres | 3h | TASK-282, TASK-283, TASK-269, TASK-278 |
| TASK-286 | [TEST] | Behat fraîcheur par source et parité écran/API | 2h | TASK-284, TASK-285 |
| TASK-287 | [REV] | Revue DoD et fidélité US-023 | 0,5h | TASK-286 |

**Total estimé** : 11h

## US-024 : Connecteur Float en lecture seule (Epic EPIC-006, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-288 | [DOC] | ADR-010 : connecteur Float en lecture seule | 2h | - |
| TASK-289 | [UX] | Maquette de l'écran Imports avec la source Float | 1,5h | - |
| TASK-290 | [BE] | Client Float en lecture seule : port, verbe unique, simulé | 4h | TASK-247, TASK-288 |
| TASK-291 | [BE] | Adaptateur Float vers le format commun et correspondances | 4h | TASK-290 |
| TASK-292 | [DB] | Source float_api (migration lane C) | 1h | - |
| TASK-293 | [BE] | Import Float planifié (Scheduler) et commande manuelle | 3h | TASK-291, TASK-292 |
| TASK-294 | [FE-WEB] | Source Float sur l'écran Imports et bouton « Lancer l'import Float » | 2h | TASK-289, TASK-293 |
| TASK-295 | [TEST] | Behat import Float, preuve GET seul et parité écran/API | 3,5h | TASK-294 |
| TASK-296 | [REV] | Revue DoD et fidélité US-024 | 1h | TASK-295 |

**Total estimé** : 22h

## US-025 : Proposition de synthèse IA du point hebdomadaire (Epic EPIC-006, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-297 | [DOC] | ADR-011 : synthèse IA, fournisseur, données envoyées et garde-fous | 1,5h | TASK-247 |
| TASK-298 | [UX] | Maquette du bouton Synthèse et du bloc Proposition | 2,5h | - |
| TASK-299 | [DB] | Journal appel_ia (migration lane D) | 1h | - |
| TASK-300 | [BE] | Pseudonymisation et construction de la consigne | 3h | TASK-297 |
| TASK-301 | [BE] | Port AssistantRedaction, adaptateur simulé et adaptateur Anthropic | 3,5h | TASK-247, TASK-300 |
| TASK-302 | [BE] | ProposerSynthese : fonction coupée, plafond et journal | 3h | TASK-299, TASK-301 |
| TASK-303 | [BE] | API de proposition de synthèse | 1,5h | TASK-302 |
| TASK-304 | [FE-WEB] | Bouton Synthèse et bloc Proposition du point hebdomadaire | 3h | TASK-298, TASK-302 |
| TASK-305 | [TEST] | Behat synthèse IA, pseudonymisation et parité écran/API | 3h | TASK-303, TASK-304 |
| TASK-306 | [REV] | Revue DoD et fidélité US-025 | 1h | TASK-305 |

**Total estimé** : 23h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-247 | [OPS] | Dépendances des connecteurs : http-client, scheduler, SDK Anthropic | 1,5h | - |
| TASK-248 | [OPS] | Outil de vérification mobile à 375 px, en clair et en sombre | 4h | - |
| TASK-249 | [OPS] | Pré-clôture à mi-sprint : audits, mises à jour, écarts aux maquettes | 4h | TASK-248, TASK-258, TASK-261 |
| TASK-250 | [OPS] | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3h | TASK-248, TASK-269, TASK-281, TASK-287, TASK-296, TASK-306 |
| TASK-251 | [OPS] | Pré-clôture finale avant la PR : audits, mises à jour, écarts aux maquettes | 5h | TASK-249, TASK-250, TASK-269, TASK-281, TASK-287, TASK-296, TASK-306 |
| TASK-252 | [REV] | Revue des actions de la rétro du sprint 5 | 1h | TASK-249, TASK-248, TASK-251 |
| TASK-307 | [REV] | Démonstration du sprint sur demo après merge | 3h | TASK-251, TASK-252, TASK-258, TASK-269, TASK-281, TASK-287, TASK-296, TASK-306 |

**Total estimé** : 21,5h

## Graphe de dépendances

```mermaid
graph TD
    TASK-248 --> TASK-249
    TASK-258 --> TASK-249
    TASK-261 --> TASK-249
    TASK-248 --> TASK-250
    TASK-269 --> TASK-250
    TASK-281 --> TASK-250
    TASK-287 --> TASK-250
    TASK-296 --> TASK-250
    TASK-306 --> TASK-250
    TASK-249 --> TASK-251
    TASK-250 --> TASK-251
    TASK-269 --> TASK-251
    TASK-281 --> TASK-251
    TASK-287 --> TASK-251
    TASK-296 --> TASK-251
    TASK-306 --> TASK-251
    TASK-249 --> TASK-252
    TASK-248 --> TASK-252
    TASK-251 --> TASK-252
    TASK-248 --> TASK-254
    TASK-255 --> TASK-256
    TASK-253 --> TASK-257
    TASK-254 --> TASK-257
    TASK-256 --> TASK-257
    TASK-257 --> TASK-258
    TASK-259 --> TASK-260
    TASK-259 --> TASK-261
    TASK-260 --> TASK-261
    TASK-259 --> TASK-262
    TASK-262 --> TASK-263
    TASK-261 --> TASK-263
    TASK-262 --> TASK-264
    TASK-261 --> TASK-264
    TASK-262 --> TASK-265
    TASK-261 --> TASK-265
    TASK-262 --> TASK-266
    TASK-261 --> TASK-266
    TASK-262 --> TASK-267
    TASK-261 --> TASK-267
    TASK-263 --> TASK-268
    TASK-264 --> TASK-268
    TASK-265 --> TASK-268
    TASK-266 --> TASK-268
    TASK-267 --> TASK-268
    TASK-268 --> TASK-269
    TASK-271 --> TASK-272
    TASK-271 --> TASK-273
    TASK-272 --> TASK-274
    TASK-273 --> TASK-274
    TASK-274 --> TASK-275
    TASK-275 --> TASK-276
    TASK-272 --> TASK-277
    TASK-270 --> TASK-278
    TASK-275 --> TASK-278
    TASK-258 --> TASK-278
    TASK-270 --> TASK-279
    TASK-275 --> TASK-279
    TASK-278 --> TASK-279
    TASK-276 --> TASK-280
    TASK-279 --> TASK-280
    TASK-277 --> TASK-280
    TASK-280 --> TASK-281
    TASK-283 --> TASK-284
    TASK-282 --> TASK-285
    TASK-283 --> TASK-285
    TASK-269 --> TASK-285
    TASK-278 --> TASK-285
    TASK-284 --> TASK-286
    TASK-285 --> TASK-286
    TASK-286 --> TASK-287
    TASK-247 --> TASK-290
    TASK-288 --> TASK-290
    TASK-290 --> TASK-291
    TASK-291 --> TASK-293
    TASK-292 --> TASK-293
    TASK-289 --> TASK-294
    TASK-293 --> TASK-294
    TASK-294 --> TASK-295
    TASK-295 --> TASK-296
    TASK-247 --> TASK-297
    TASK-297 --> TASK-300
    TASK-247 --> TASK-301
    TASK-300 --> TASK-301
    TASK-299 --> TASK-302
    TASK-301 --> TASK-302
    TASK-302 --> TASK-303
    TASK-298 --> TASK-304
    TASK-302 --> TASK-304
    TASK-303 --> TASK-305
    TASK-304 --> TASK-305
    TASK-305 --> TASK-306
    TASK-251 --> TASK-307
    TASK-252 --> TASK-307
    TASK-258 --> TASK-307
    TASK-269 --> TASK-307
    TASK-281 --> TASK-307
    TASK-287 --> TASK-307
    TASK-296 --> TASK-307
    TASK-306 --> TASK-307
```

Chemin critique : US-020 (documentation, formules, lecture, handler, écran, tests, ~25 h en séquence), puis US-024 (~17 h). TASK-247 (dépendances Composer) passe seule avant les lanes. Les maquettes de US-020, US-023, US-024 et US-025 doivent être validées par le PO avant leur intégration. US-041 et US-020 modifient l'accueil du directeur : US-041 est fusionnée la première.

## Répartition par couche

| Type | Tâches | Heures |
|------|--------|--------|
| [OPS] | 5 | 17,5h |
| [UX] | 4 | 8,5h |
| [DB] | 3 | 3,5h |
| [BE] | 16 | 49h |
| [FE-WEB] | 15 | 42,5h |
| [TEST] | 6 | 17h |
| [DOC] | 4 | 6,5h |
| [REV] | 8 | 9,5h |

## Conventions

- ID `TASK-[NNN]`, taille 0,5 h à 8 h, un responsable par tâche, au plus 2 tâches en cours.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do | in-progress | done | blocked`.
- Une tâche est terminée quand ses critères de validation et sa DoD sont cochés.
