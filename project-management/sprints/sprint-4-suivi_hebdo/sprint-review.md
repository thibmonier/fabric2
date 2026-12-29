# Sprint 4 — Revue

## Informations

| Attribut | Valeur |
|----------|--------|
| Sprint | sprint-4-suivi_hebdo « Suivi hebdomadaire » |
| Période | 2026-12-29 → 2027-01-08 (livré le 2026-12-29) |
| Engagé | 41 points, 9 stories (capacité 40) |
| Livré | 41 points, 9 stories en revue, 0 bloquée |
| PR | #13, mergée le 2026-12-29 (`f17220c`) |

## Objectif du sprint

> Le chef de projet remplit son point hebdomadaire prérempli (reste à faire, santé, jalon), suit l'échéancier et le staffing, échange notes et décisions avec le directeur et lui demande des arbitrages, sur demo.

**Statut : ✅ atteint sur demo** (démonstration du 2026-12-29, TASK-192).

## Stories livrées

| US | Titre | Points | Écarts admis (détail dans la fiche) |
|----|-------|--------|-------------------------------------|
| US-038 | Écarts de la démonstration du sprint 3 | 3 | Clé rattachée appliquée au rejeu de l'import ; badge « À traiter » ajouté ; pas de recherche pour l'administrateur |
| US-009 | Échéancier et alerte de facturation | 5 | — |
| US-010 | Staffing à 8 semaines | 5 | Pas de besoin, de KPI ni de graphique ; tableau défilant dans la demi-largeur |
| US-011 | Point hebdomadaire prérempli | 5 | Pas de brouillon ni de synthèse IA ; staffing, facturé et actions échues « Non alimenté » |
| US-012 | Cotations et statut global justifié | 5 | Tendance saisie sous chaque axe ; seuil critique évalué directement (`shortcut:` jusqu'à US-016) |
| US-013 | Confiance dans le prochain jalon | 3 | Jalons non importés : posés par le jeu fictif |
| US-014 | Fil de notes, décisions et actions | 5 | Saisie et fil empilés dans la demi-largeur ; responsable choisi entre le CP et la personne connectée |
| US-015 | Demande d'arbitrage et réponse du directeur | 5 | Deux options à l'écran (le domaine en accepte plus) |
| US-022 | Graphique « Atterrissage dans le temps » | 5 | ECharts complet (~1,1 Mo, chargé à la demande) ; pas de pointillé de prévision |

Tâches transverses faites : TASK-125 à 128 (worktrees depuis la branche du sprint, aperçu HTTP par lane, unicité des phrases Behat, `Tools/verifier-avant-push.sh` complet).

## Qualité

- `Tools/verifier-avant-push.sh` vert sur la branche fusionnée : 1 115 tests PHPUnit, 149 scénarios Behat, PHPStan max, Deptrac, PHP-CS-Fixer, styles inline, unicité des étapes Behat.
- 7 migrations, toutes réversibles (down puis up rejoués par les lanes).
- Chaque commit `feat` est précédé de son commit `test` ; pour les écrans du point hebdomadaire, le rouge n'a pas été constaté par la lane C.
- `composer.json` : délai des scripts porté à 15 min, la suite avec couverture dépassant les 300 s par défaut.

## Revue visuelle (orchestrateur, aperçu local, données fictives)

Comparé aux maquettes validées, en clair et en sombre : fiche projet (en-tête, graphique, staffing, échéancier, notes, arbitrage), point hebdomadaire, accueil du directeur. Aucun style en ligne.

Écarts relevés par l'orchestrateur :
1. **En-tête de la fiche** : « prochain jalon : non renseigné » restait écrit en dur malgré US-013. **Corrigé** (test puis correctif, `9ac10be`) : « prochain jalon : Recette usager 05/02 ».
2. **Accueil du directeur** : la carte « Facturation en retard » annonce encore « L'échéancier arrivera dans un prochain sprint », alors que US-009 le livre. **Non corrigé**, reporté au sprint 5 (alimenter la carte par les alertes `echeance_non_facturee`).

L'objectif de la rétro du sprint 3 (≤ 1 écart restant relevé par l'orchestrateur) est tenu : 1 écart restant.

Non vérifié : écran mobile (375 px) du point hebdomadaire ; contrastes mesurés dans le navigateur (calculés sur les jetons seulement).

## Démonstration sur demo

2026-12-29, après le déploiement Railway du merge (`f17220c`, SUCCESS, `/sante` 200). Base de demo conservée (pas de rechargement des fixtures) : les CSV fictifs `07-echeances`, `08-affectations` et `09-absences` ont été importés par l'API (12, 40 et 3 lignes, 0 anomalie).

- **Camille (CP), fiche « Application mobile »** : graphique d'atterrissage, staffing à 8 semaines (absences comprises), échéancier avec l'alerte critique « 25 jours pour un seuil de 15 », fil de notes : note publiée et affichée aussitôt, demande d'arbitrage envoyée (« En attente », échéance 15/01).
- **Camille, point hebdomadaire semaine 53** : prérempli (reste à faire 60 j, atterrissage 65,5 j) ; confiance désactivée faute de jalon (« aucun jalon à venir », US-013 CA-5) ; publication refusée tant que le statut global est plus favorable que le pire axe sans justification (US-012) ; point publié à « À surveiller ».
- **Dominique (DP), accueil** : la demande apparaît dans « Décisions attendues » ; réponse (option A et commentaire) enregistrée, la demande passe « Tranchée ».
- **Retour côté CP** : la carte « Arbitrage tranché » affiche l'option retenue, le commentaire, l'auteur et la date.
- CSP : aucune violation ; aucun attribut `style`.

Données de démonstration laissées sur demo : une note, un arbitrage tranché et un point hebdomadaire sur PRJ-003, préfixés « Démo sprint 4 ».

Non montré : le prochain jalon dans l'en-tête et la confiance, car demo n'a pas de jalon (aucun import, seul le jeu fictif en pose) ; ils sont visibles après un rechargement des fixtures.
