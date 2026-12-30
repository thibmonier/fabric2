# Sprint 6 - Kanban Board

> **Vue générée** : régénérée depuis `.bmad/sprint-status.yaml` par `/bear-workflow:status --board`. Ne pas éditer à la main.
> **Sprint Goal**: Le directeur suit les chiffres de la BU avec leurs cibles, la fiche projet suit la maquette avec ses sous-écrans, les écarts de la démonstration du sprint 5 sont corrigés, et les fonctions non bloquantes (fraîcheur par source, Float en lecture seule, synthèse IA) sont démontrées sur des adaptateurs simulés.
> **Période**: 2026-12-30 → 2027-01-08

---

## to-do

| ID | US | Tâche | Estimation | Assigné |
|----|-----|-------|------------|---------|
| TASK-247 | transverse | Dépendances des connecteurs : http-client, scheduler, SDK Anthropic | 1,5h | @dev |
| TASK-248 | transverse | Outil de vérification mobile à 375 px, en clair et en sombre | 4h | @dev |
| TASK-249 | transverse | Pré-clôture à mi-sprint : audits, mises à jour, écarts aux maquettes | 4h | @dev |
| TASK-250 | transverse | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3h | @dev |
| TASK-251 | transverse | Pré-clôture finale avant la PR : audits, mises à jour, écarts aux maquettes | 5h | @dev |
| TASK-252 | transverse | Revue des actions de la rétro du sprint 5 | 1h | @dev |
| TASK-253 | US-041 | Infobulle et totaux du graphique d'activité | 2,5h | @dev |
| TASK-254 | US-041 | Badge de la carte Facturation en retard dans la carte à 1 470 px | 1,5h | @dev |
| TASK-255 | US-041 | Variation et tendance dans les décisions à prendre | 3h | @dev |
| TASK-256 | US-041 | Colonnes « Cette semaine » et « 8 semaines » alimentées | 1,5h | @dev |
| TASK-257 | US-041 | Behat des trois écarts de la démonstration | 1,5h | @dev |
| TASK-258 | US-041 | Revue DoD et capture à 1 470 px et 375 px (US-041) | 1h | @dev |
| TASK-259 | US-040 | Plan des écrans de la fiche projet et écarts admis | 1,5h | @dev |
| TASK-260 | US-040 | Indicateur « Facturé » alimenté par l'échéancier (écran et API) | 3h | @dev |
| TASK-261 | US-040 | Fiche projet réordonnée selon la maquette | 4h | @dev |
| TASK-262 | US-040 | Contrôleur des sous-écrans de la fiche, droits et fil d'Ariane | 3h | @dev |
| TASK-263 | US-040 | Sous-écran « Reste à faire » et son historique | 4h | @dev |
| TASK-264 | US-040 | Sous-écran « Notes et décisions » | 2,5h | @dev |
| TASK-265 | US-040 | Sous-écran « Échéancier » | 3h | @dev |
| TASK-266 | US-040 | Sous-écran « Staffing » | 3h | @dev |
| TASK-267 | US-040 | Sous-écran « Arbitrage » | 2,5h | @dev |
| TASK-268 | US-040 | Behat de la fiche et des sous-écrans, parité écran/API | 4h | @dev |
| TASK-269 | US-040 | Revue DoD et fidélité US-040 | 1h | @dev |
| TASK-270 | US-020 | Maquette du bloc « Chiffres de la BU » et du détail d'un chiffre | 3h | @dev |
| TASK-271 | US-020 | Formules du CDC §10, cibles et mois de référence ; ADR-009 | 1,5h | @dev |
| TASK-272 | US-020 | Cibles de la BU en base (migration lane B) | 1,5h | @dev |
| TASK-273 | US-020 | Formules pures : TACE, CA produit, TJM réalisé, carnet, marge de la BU | 4,5h | @dev |
| TASK-274 | US-020 | Lecture DBAL des chiffres mensuels sur 6 mois | 4,5h | @dev |
| TASK-275 | US-020 | Requête ChiffresBu, droits du directeur et masquage des coûts | 3,5h | @dev |
| TASK-276 | US-020 | API GET /api/v1/bu/chiffres?mois= | 2,5h | @dev |
| TASK-277 | US-020 | Jeu fictif : 6 mois de temps, contrats et échéances | 2h | @dev |
| TASK-278 | US-020 | Bloc « Chiffres de la BU » de l'accueil du directeur | 3,5h | @dev |
| TASK-279 | US-020 | Détail d'un chiffre : tendance sur 6 mois et formule | 3,5h | @dev |
| TASK-280 | US-020 | Behat chiffres de la BU, parité écran/API et performance | 3h | @dev |
| TASK-281 | US-020 | Revue DoD et fidélité US-020 | 1h | @dev |
| TASK-282 | US-023 | Maquette de la mention de fraîcheur par source | 1,5h | @dev |
| TASK-283 | US-023 | Dernier import appliqué par source et seuil d'ancienneté | 2,5h | @dev |
| TASK-284 | US-023 | API GET /api/v1/sources/fraicheur | 1,5h | @dev |
| TASK-285 | US-023 | Mention de fraîcheur par source sur les écrans de chiffres | 3h | @dev |
| TASK-286 | US-023 | Behat fraîcheur par source et parité écran/API | 2h | @dev |
| TASK-287 | US-023 | Revue DoD et fidélité US-023 | 0,5h | @dev |
| TASK-288 | US-024 | ADR-010 : connecteur Float en lecture seule | 2h | @dev |
| TASK-289 | US-024 | Maquette de l'écran Imports avec la source Float | 1,5h | @dev |
| TASK-290 | US-024 | Client Float en lecture seule : port, verbe unique, simulé | 4h | @dev |
| TASK-291 | US-024 | Adaptateur Float vers le format commun et correspondances | 4h | @dev |
| TASK-292 | US-024 | Source float_api (migration lane C) | 1h | @dev |
| TASK-293 | US-024 | Import Float planifié (Scheduler) et commande manuelle | 3h | @dev |
| TASK-294 | US-024 | Source Float sur l'écran Imports et bouton « Lancer l'import Float » | 2h | @dev |
| TASK-295 | US-024 | Behat import Float, preuve GET seul et parité écran/API | 3,5h | @dev |
| TASK-296 | US-024 | Revue DoD et fidélité US-024 | 1h | @dev |
| TASK-297 | US-025 | ADR-011 : synthèse IA, fournisseur, données envoyées et garde-fous | 1,5h | @dev |
| TASK-298 | US-025 | Maquette du bouton Synthèse et du bloc Proposition | 2,5h | @dev |
| TASK-299 | US-025 | Journal appel_ia (migration lane D) | 1h | @dev |
| TASK-300 | US-025 | Pseudonymisation et construction de la consigne | 3h | @dev |
| TASK-301 | US-025 | Port AssistantRedaction, adaptateur simulé et adaptateur Anthropic | 3,5h | @dev |
| TASK-302 | US-025 | ProposerSynthese : fonction coupée, plafond et journal | 3h | @dev |
| TASK-303 | US-025 | API de proposition de synthèse | 1,5h | @dev |
| TASK-304 | US-025 | Bouton Synthèse et bloc Proposition du point hebdomadaire | 3h | @dev |
| TASK-305 | US-025 | Behat synthèse IA, pseudonymisation et parité écran/API | 3h | @dev |
| TASK-306 | US-025 | Revue DoD et fidélité US-025 | 1h | @dev |
| TASK-307 | transverse | Démonstration du sprint sur demo après merge | 3h | @dev |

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

- **Tâches** : 61 au total | 0 terminées (0%)
- **Heures** : 154h estimées | 0h passées | 154h restantes
- **Vélocité prévue** : 30 points engagés (capacité 40)

## User Stories du Sprint

| US | Points | Statut | Tasks | Progression |
|----|--------|--------|-------|-------------|
| US-041 | 2 | ready-for-dev | 6 | 0/6 |
| US-040 | 8 | ready-for-dev | 11 | 0/11 |
| US-020 | 8 | ready-for-dev | 12 | 0/12 |
| US-023 | 2 | ready-for-dev | 6 | 0/6 |
| US-024 | 5 | ready-for-dev | 9 | 0/9 |
| US-025 | 5 | ready-for-dev | 10 | 0/10 |

_Dernière génération: 2026-12-30_
