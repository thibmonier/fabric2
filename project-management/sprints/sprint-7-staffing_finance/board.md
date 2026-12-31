# Sprint 7 - Kanban Board

> **Vue générée** : régénérée depuis `.bmad/sprint-status.yaml` par `/bear-workflow:status --board`. Ne pas éditer à la main.
> **Sprint Goal**: Le directeur dispose des écrans « Staffing et ressources » (avec le besoin non couvert) et « Finance » dans le menu, les écarts de la démonstration du sprint 6 sont corrigés, les connecteurs Float et IA sont confrontés à la réalité de demo, les tuiles de la BU et la marge de la fiche projet sont complètes, et la dette d'architecture relevée au sprint 6 est résorbée.
> **Période**: 2027-01-04 → 2027-01-15

---

## to-do

| ID | US | Tâche | Estimation | Assigné |
|----|-----|-------|------------|---------|
| TASK-308 | transverse | CHANGELOG en fragments assemblés en fin de sprint | 3h | @dev |
| TASK-309 | transverse | Vérification complète après chaque fusion de lane | 2,5h | @dev |
| TASK-310 | transverse | Comparaison écran / maquette dans chaque lane (Playwright) | 4h | @dev |
| TASK-311 | transverse | Pré-clôture à mi-sprint : audits, mises à jour, écarts aux maquettes | 4h | @dev |
| TASK-312 | transverse | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3h | @dev |
| TASK-313 | transverse | Pré-clôture finale avant la PR : audits, mises à jour, écarts aux maquettes | 5h | @dev |
| TASK-314 | transverse | Revue des actions de la rétro du sprint 6 | 1h | @dev |
| TASK-315 | US-050 | Fusion de `Statut` et `StatutCalcule` en un seul type | 4h | @dev |
| TASK-316 | US-050 | Port de lecture des personnes connues, sans SQL sur `collaborateur` | 3h | @dev |
| TASK-317 | US-050 | Non-régression : santé, synthèse IA et couches | 1,5h | @dev |
| TASK-318 | US-050 | Revue DoD US-050 | 0,5h | @dev |
| TASK-319 | US-049 | Tests de caractérisation des chiffres de la BU avant refactorisation | 2,5h | @dev |
| TASK-320 | US-049 | Interface `Indicateur` et une stratégie par indicateur de la BU | 5h | @dev |
| TASK-321 | US-049 | Découper `ChiffreBuVue` (246 lignes) et `MoisChiffres` | 3h | @dev |
| TASK-322 | US-049 | Raccourcir `DbalChiffresBuLecture::chiffres` et séparer les requêtes | 2,5h | @dev |
| TASK-323 | US-049 | Non-régression Behat des chiffres de la BU et mutation | 1,5h | @dev |
| TASK-324 | US-049 | Revue DoD US-049 | 0,5h | @dev |
| TASK-325 | US-044 | Lecture du prévu du mois et des personnes sans mission | 4h | @dev |
| TASK-326 | US-044 | Sous-lignes dans les stratégies facturation et intercontrat, et dans l'API | 3h | @dev |
| TASK-327 | US-044 | Sous-lignes affichées sur les tuiles et le détail | 2h | @dev |
| TASK-328 | US-044 | Behat des sous-lignes et parité écran/API | 2h | @dev |
| TASK-329 | US-044 | Revue DoD et fidélité US-044 | 1h | @dev |
| TASK-330 | US-045 | Montant de la marge à terminaison dans les indicateurs (écran et API) | 2h | @dev |
| TASK-331 | US-045 | Ligne « Marge à terminaison » : montant puis pourcentage | 1h | @dev |
| TASK-332 | US-045 | Behat de la marge à terminaison et parité API | 1,5h | @dev |
| TASK-333 | US-045 | Revue DoD et fidélité US-045 | 0,5h | @dev |
| TASK-334 | US-042 | Jours entiers dans les alertes de l'accueil du chef de projet | 2h | @dev |
| TASK-335 | US-042 | Lien « Point hebdomadaire » du menu vers le point à faire | 3h | @dev |
| TASK-336 | US-042 | Jeu fictif : aucun point de la semaine pour les 3 projets de Camille | 2,5h | @dev |
| TASK-337 | US-042 | Behat des écarts de la démonstration du sprint 6 | 1,5h | @dev |
| TASK-338 | US-042 | Revue DoD et capture à 1 470 px et 375 px (US-042) | 1h | @dev |
| TASK-339 | US-043 | Contrat de l'API Float confronté à sa documentation publique | 3h | @dev |
| TASK-340 | US-043 | Jeu Float simulé et correspondances alignés sur les clés de demo | 3h | @dev |
| TASK-341 | US-043 | Commutateur `FLOAT_ACTIF` : simulation tant que le connecteur réel n'est pas activé | 1,5h | @dev |
| TASK-342 | US-043 | Commande `app:verifier-connecteurs` (sonde en lecture seule) | 3h | @dev |
| TASK-343 | US-043 | Behat de l'import Float sans anomalie et de la sonde | 2h | @dev |
| TASK-344 | US-043 | Revue DoD US-043 et essai réel sur demo | 2h | @dev |
| TASK-345 | US-046 | Maquettes sombre et mobile de « Staffing et ressources » | 4h | @dev |
| TASK-346 | US-046 | ADR-012 : formules du staffing, de la finance et périmètre des écrans | 2,5h | @dev |
| TASK-347 | US-046 | Index des lectures hebdomadaires et seuils du staffing (migration lane C) | 1,5h | @dev |
| TASK-348 | US-046 | Formules pures : capacité, charge, taux d'occupation, personnes à traiter | 4h | @dev |
| TASK-349 | US-046 | Lecture DBAL des ressources sur l'horizon (charge, capacité, personnes) | 5h | @dev |
| TASK-350 | US-046 | Requête ConsulterRessources, droit du directeur et filtres | 4h | @dev |
| TASK-351 | US-046 | API GET /api/v1/bu/staffing | 2,5h | @dev |
| TASK-352 | US-046 | Entrée « Staffing et ressources » du menu | 1,5h | @dev |
| TASK-353 | US-046 | Écran « Staffing et ressources » : tuiles, filtres et graphique | 4,5h | @dev |
| TASK-354 | US-046 | Écran « Staffing et ressources » : personnes à traiter, profils et actions attendues | 4h | @dev |
| TASK-355 | US-046 | Jeu fictif : affectations provisoires, congés, personnes libres et surchargées | 2,5h | @dev |
| TASK-356 | US-046 | Behat « Staffing et ressources », parité écran/API et performance | 4h | @dev |
| TASK-357 | US-046 | Revue DoD et fidélité US-046 | 1h | @dev |
| TASK-358 | US-047 | Maquette du formulaire de déclaration d'un besoin | 2h | @dev |
| TASK-359 | US-047 | Table besoin (migration lane C) | 1,5h | @dev |
| TASK-360 | US-047 | Domaine Besoin et DeclarerBesoin (validation, droits) | 4h | @dev |
| TASK-361 | US-047 | Besoin non couvert : besoin déclaré moins affecté, par projet et par profil | 3h | @dev |
| TASK-362 | US-047 | API des besoins d'un projet | 2,5h | @dev |
| TASK-363 | US-047 | Ligne « Besoin » et formulaire sur le staffing du projet | 4h | @dev |
| TASK-364 | US-047 | Jeu fictif : besoins déclarés sur trois projets | 1,5h | @dev |
| TASK-365 | US-047 | Behat de la déclaration d'un besoin et parité écran/API | 3h | @dev |
| TASK-366 | US-047 | Revue DoD et fidélité US-047 | 1h | @dev |
| TASK-367 | US-048 | Maquettes sombre et mobile de « Finance » | 4h | @dev |
| TASK-368 | US-048 | Lecture DBAL de la finance : 12 mois, par client et par projet | 5h | @dev |
| TASK-369 | US-048 | Requête ConsulterFinance, droit du directeur et masquage des coûts | 3,5h | @dev |
| TASK-370 | US-048 | API GET /api/v1/bu/finance | 2,5h | @dev |
| TASK-371 | US-048 | Entrée « Finance » du menu et route de l'écran | 1h | @dev |
| TASK-372 | US-048 | Écran « Finance » : tuiles, filtres et graphiques sur 12 mois | 4,5h | @dev |
| TASK-373 | US-048 | Écran « Finance » : tableau marge et facturation par projet | 3,5h | @dev |
| TASK-374 | US-048 | Behat « Finance », parité écran/API et performance | 3,5h | @dev |
| TASK-375 | US-048 | Revue DoD et fidélité US-048 | 1h | @dev |
| TASK-376 | transverse | Démonstration du sprint sur demo après merge | 3h | @dev |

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

- **Tâches** : 69 au total | 0 terminées (0%)
- **Heures** : 183h estimées | 0h passées | 183h restantes
- **Vélocité prévue** : 26 points engagés (capacité 40)

## User Stories du Sprint

| US | Points | Statut | Tasks | Progression |
|----|--------|--------|-------|-------------|
| US-042 | 2 | ready-for-dev | 5 | 0/5 |
| US-043 | 3 | ready-for-dev | 6 | 0/6 |
| US-044 | 2 | ready-for-dev | 5 | 0/5 |
| US-045 | 1 | ready-for-dev | 4 | 0/4 |
| US-046 | 6 | ready-for-dev | 13 | 0/13 |
| US-047 | 3 | ready-for-dev | 9 | 0/9 |
| US-048 | 4 | ready-for-dev | 9 | 0/9 |
| US-049 | 3 | ready-for-dev | 6 | 0/6 |
| US-050 | 2 | ready-for-dev | 4 | 0/4 |

_Dernière génération: 2026-12-31_
