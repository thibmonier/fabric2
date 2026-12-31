# Revue — Sprint 6 « BU et P1 »

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2026-12-31 (préparation ; la démonstration sur demo suit le merge) |
| Période du sprint | 2026-12-30 → 2027-01-08 (prévue) ; travail des lanes réalisé les 30 et 31/12 |
| Durée de la revue | 2 h, à planifier après la démonstration (TASK-307) |
| Animateur | orchestrateur (Claude) |
| PR | #21, branche `feature/sprint-6-bu_et_p1` (122 commits, fusions des lanes A, B, C, D, E, G, H, I, T) |

## Participants

- [ ] Product Owner (valide, pose les variables Railway, tranche D5)
- [x] Scrum Master / orchestrateur (Claude)
- [x] Lanes d'agents (T, A, B, C, D, E, G, H, I)

## Sprint Goal

> « Le directeur suit les chiffres de la BU avec leurs cibles, la fiche projet suit la maquette avec ses sous-écrans, les écarts de la démonstration du sprint 5 sont corrigés, et les fonctions non bloquantes (fraîcheur par source, Float en lecture seule, synthèse IA) sont démontrées sur des adaptateurs simulés. »

**Atteint : ✅ atteint.** Démonstration faite sur demo le 31/12/2026 après le merge de la PR #21 (commit 5155516), voir « Démonstration réalisée » ci-dessous.

## User stories livrées

| ID | Titre | Points | Démo | Statut |
|----|-------|--------|------|--------|
| US-041 | Corriger les écarts de la démonstration du sprint 5 | 2 | ⏳ demo | ✅ en revue |
| US-040 | Fiche projet alignée sur la maquette, sous-écrans dédiés | 8 | ⏳ demo | ✅ en revue |
| US-020 | Chiffres de pilotage de la BU | 8 | ⏳ demo | ✅ en revue |
| US-023 | Fraîcheur des données par source | 2 | ⏳ demo | ✅ en revue |
| US-024 | Connecteur Float en lecture seule | 5 | ⏳ demo | ✅ en revue |
| US-025 | Proposition de synthèse IA du point hebdomadaire | 5 | ⏳ demo | ✅ en revue |

**Livré (en revue) : 30/30 points (100 %)**, 6 stories sur 6, 54 tâches de stories terminées. Le passage à « done » attend la validation du PO.

## User stories non terminées

Aucune. Restent après le merge deux tâches transverses : **TASK-307** (démonstration sur demo) et **TASK-252** (revue des actions de rétrospective). Elles ne sont pas des stories et sont reportées telles quelles.

## Contenu livré

- **US-041** : infobulle du graphique d'activité, badge « Facturation en retard » contenu dans sa carte, colonnes « Cette semaine » et « 8 semaines » alimentées.
- **US-040** : fiche projet en 5 blocs et 5 sous-écrans (reste à faire, notes, échéancier, staffing, arbitrage) en navigation Turbo ; « Facturé » masqué comme la marge ; nombres au format de la maquette.
- **US-020** : 8 tuiles sur l'accueil du directeur, page de détail par chiffre, `GET /api/v1/bu/chiffres`, cibles en base (TACE 85 %, CA produit 240 à 320 k€) modifiables sans redéploiement, ADR-009.
- **US-023** : fraîcheur par source (Everwin, Float), seuil de 2 jours en base, `GET /api/v1/sources/fraicheur`.
- **US-024** : adaptateur Float simulé (dev, test, demo) ou réel avec `FLOAT_API_TOKEN` ; import quotidien à 06:00 (Scheduler), commande et bouton manuels ; ADR-010.
- **US-025** : synthèse IA simulée ou Anthropic (`IA_ACTIVE=1` et clé) ; personnes pseudonymisées ; plafond de 20 appels par jour ; `POST /api/v1/projets/{id}/points-hebdo/synthese` ; ADR-011.
- **Transverses** : dépendances `anthropic-ai/sdk`, `symfony/scheduler`, `nyholm/psr7` ; Symfony 8.2.3 ; `Tools/verifier-mobile.sh` (Playwright en Docker, 375 et 1 470 px, clair et sombre).

## Métriques

| Métrique | Valeur | Tendance |
|----------|--------|----------|
| Points planifiés | 30 (capacité 40) | — |
| Points livrés (en revue) | 30 | — |
| Vélocité | 30 | ↘️ vs 41 (S4) ; ↗️ vs 28 (S5) ; historique S2 à S5 : 29, 56, 41, 28 |
| Taux de complétion | 100 % | = S5 |
| Tâches | 61 planifiées (54 de stories + 7 transverses), 59 terminées, 2 reportées | — |
| Tests PHPUnit | 1 770 (1 432 au S5) | ↗️ |
| Couverture | 96,45 % (96,21 % au S5) | ↗️ |
| Scénarios Behat | 223 (175 au S5) | ↗️ |
| Défauts mobiles (`verifier-mobile.sh`) | 60 → 0 | ↘️ |
| Constats de la pré-clôture de mi-sprint | 34, dont 8 hauts tous corrigés | — |

Qualité du dernier `Tools/verifier-avant-push.sh` (commit 2b2339c) : PHPStan niveau max, Deptrac, php-cs-fixer, migrations (28, plages par lane), `php -l`, `composer audit` et `importmap:audit` sans alerte.

> Les 7 tâches transverses : TASK-247 à 252 et TASK-307. Le graphique de burndown n'est pas reproduit : les stories sont passées en revue en bloc le 30/12 (fusions des lanes), il n'aurait pas de lecture utile.

## Démonstration prévue (sur demo, après merge)

Prérequis : variables Railway posées, données fictives rechargées.

1. **US-041 et US-040** (~8 min) : accueil des projets (infobulle, badge, colonnes), fiche projet et ses 5 sous-écrans, « Facturé » absent pour un profil sans droit.
2. **US-020** (~6 min) : accueil du directeur, 8 tuiles et cibles, détail d'un chiffre, tendance sur 6 mois.
3. **US-023 et US-024** (~5 min) : écran Imports, fraîcheur par source, import Float simulé manuel, mention « ancienne » au-delà de 2 jours.
4. **US-025** (~5 min) : synthèse du point hebdomadaire, relecture et modification avant publication, mention de pseudonymisation.
5. **Mobile** (~3 min) : mêmes écrans à 375 px, clair et sombre.

## Démonstration réalisée (31/12/2026, demo)

Déploiement Railway du commit 5155516 : SUCCESS, `/sante` 200. Données fictives rechargées (12 projets, 10 alertes, 27 points hebdomadaires, 9 imports). `IA_ACTIVE` posé par le PO.

- **Connexion** : la page de connexion n'a ni menu ni en-tête ; une personne déjà connectée qui l'ouvre revient sur son accueil.
- **Dominique (directeur)** : accueil avec les 8 tuiles « Chiffres de la BU » et leurs cibles (TACE 62,5 % sous la cible de 85 %, CA produit 121 k€ sous la cible de 240 à 320 k€), mention de fraîcheur Everwin/Float ; détail du TACE (tendance sur 6 mois, formule, données du mois, barre « Sources »).
- **Administrateur** : carte Float de l'écran Imports (API en lecture seule, prochain import le 01/01 à 06:00, jeton jamais affiché). « Lancer l'import Float » affiche « Import Float lancé » ; import simulé appliqué, 8 allocations lues, 8 anomalies attendues (clés Float sans correspondance sur demo).
- **Camille (chef de projet)** : la fraîcheur Float passe à 31/12 18:02 sous le titre de l'accueil ; fiche projet au format de la maquette (« 100 j » avec le badge « +11,1 % », « 22,5 % », « 22 950 € », « 62 % »).
- **Synthèse IA** : le point hebdomadaire de la semaine 53 existe déjà pour les trois projets de Camille dans le jeu fictif, le bloc « Synthèse » n'a donc pas pu être montré à l'écran. Vérifiée par l'API avec le profil de Camille : `POST /api/v1/projets/{id}/points-hebdo/synthese` répond 200, « Proposition, à valider », adaptateur simulé.

Écarts relevés pendant la démonstration, pour le sprint 7 :
1. Les alertes de l'accueil du chef de projet affichent encore les jours au centième (« 99,99 j ») : le format de la fiche n'est appliqué qu'à la fiche.
2. Le lien « Point hebdomadaire » de la barre latérale ramène à la liste des projets hors fiche ; le jeu fictif remplit déjà la semaine en cours, ce qui empêche de montrer le formulaire et la synthèse.
3. Les clés de l'import Float simulé n'ont pas de correspondance sur demo : toutes les lignes partent en anomalie.

## Écarts admis (consignés dans les fiches)

- **Tuiles BU** : sous-lignes « prévus au mois · % à date » (facturation) et « N personnes sans mission » (intercontrat) non fournies ; TJM calculé sur le CA produit.
- **Fiche projet** : « Besoin » du staffing non modélisé ; montant de la marge à terminaison absent du calcul.
- **Float** : un seul message d'échec (jeton refusé ou Float injoignable), la cause n'est pas conservée ; contrat de l'API Float à confirmer avant le premier appel réel.
- **Barre latérale** : « Staffing et ressources » et « Finance » de la maquette absents (écrans non construits) ; carte Finance vide retirée de l'accueil du directeur.

## Points de vigilance de l'incrément

- **Aucun appel réel** à Float ni à Anthropic n'a été testé : tout est démontré sur des adaptateurs simulés. Le premier essai réel revient au PO, une fois les clés posées.
- Les écarts de structure aux maquettes ont encore été trouvés **après** les lanes, par la comparaison du coordinateur (nombres de la fiche, carte Finance périmée), et corrigés par la lane I.
- **Dette restante** de la pré-clôture : refactoring OCP des indicateurs BU (`IndicateurBu`, `ChiffreBuVue` à 235 lignes), lecture SQL de `collaborateur` depuis le contexte Projet, constats de gravité basse.

## Feedback des parties prenantes

À recueillir à la démonstration.

### Positif
- {à remplir}

### À améliorer
- {à remplir}

### Nouvelles idées
- {à remplir}

### Questions à poser au PO
1. Les cibles de la BU (TACE 85 %, CA produit 240 à 320 k€) conviennent-elles ?
2. Les sous-lignes manquantes des tuiles (facturation, intercontrat) sont-elles à construire au sprint 7 ?
3. Mention de fraîcheur dans l'en-tête de la coque : oui ou non ?
4. Faut-il construire les écrans « Staffing et ressources » et « Finance » ?
5. Décision finance D5 (masquage des coûts), en attente depuis le sprint 2 : quand ?

## Actions du PO avant ou pendant la démonstration

| Action | Détail |
|--------|--------|
| Variables Railway | `IA_ACTIVE=1` (synthèse simulée sur demo) ; si souhaité `FLOAT_API_TOKEN`, `FLOAT_API_CONTACT`, `ANTHROPIC_API_KEY`, `DEMO_ACCES_UTILISATEUR`, `DEMO_ACCES_MOT_DE_PASSE_HASH` |
| Décisions | D5 toujours en attente ; mention de fraîcheur dans l'en-tête de la coque |
| Données | rechargement des données fictives sur demo (TASK-307) |

## Impact sur le backlog

| Action | US | Description |
|--------|-----|-------------|
| À créer (proposition) | — | Sous-lignes des tuiles BU (facturation prévue au mois, personnes sans mission) |
| À créer (proposition) | — | Conserver la cause d'échec de Float (jeton refusé ou injoignable) |
| À créer (proposition) | — | Refactoring OCP des indicateurs BU (dette) |
| À arbitrer | — | Écrans « Staffing et ressources » et « Finance » |

À confirmer par le PO à la revue.

## Prochaines étapes

1. Merge de la PR #21 après validation du PO.
2. Poser les variables Railway, recharger la demo, faire la démonstration (TASK-307).
3. `/bear-workflow:retro 6 --close` après la rétrospective ; revue des actions (TASK-252) au début du sprint 7.
