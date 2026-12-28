# Sprint 2 — Rétrospective (Starfish)

> Directive : chacun a fait de son mieux avec ce qu'il savait au moment des faits.

Rétrospective faite le 2026-12-28, sprint **non clos** (stories en `review`, PR #5 en brouillon, merge et démo sur demo en attente).

## Check-in

Un seul participant (dev). Aucun verbatim d'autres membres : il n'y en a pas.

| Continuer | Commencer | Arrêter | Plus de | Moins de |
|-----------|-----------|---------|---------|----------|
| Rouge d'abord, vérifié dans `git log` (100 % des stories) | Reproduire la CI dans un conteneur propre avant le push (assets inclus) | Compter sur une vérification avant push qui n'a jamais tourné en conditions réelles | Vérification locale dans les conditions réelles de la CI (installation des assets, environnement vierge) | Raccourcis sur la sécurité sans décision d'un tiers (seuil de masquage) |
| Workers séquentiels par groupes de stories liées (3 workers, ~37 à 48 min) | Traiter le risque de déduction par différence avec la finance (D5) | Reporter la démo sur demo à après le merge sans l'avoir planifiée | Parité écran/API testée dès la story | Surprises d'outillage entre local et CI |
| Mesure du temps via l'historique `.bmad/sprint-status.yaml` | Démontrer sur demo avant de clore le sprint | | | |
| Formules pures testées à 100 % sans mutant survivant | | | | |

## Faits du sprint

- 6 stories, 29/29 points, critères 5/5, toutes en `review` ; 595 tests, 55 scénarios Behat, `composer quality` vert en local ; couverture 96,5 % et mutation rapportées par les workers.
- CI : un échec au premier push (paquets importmap non installés en CI, Live Component sans Stimulus → 500), corrigé en une tentative.
- Apprentissage : la vérification avant push (TASK-028) n'a jamais pu tourner en vrai, car elle déplace `.env.test` (bloqué par le classifieur de permissions). Elle n'aurait de toute façon pas attrapé ce problème importmap, qui ne dépend pas de `.env.test` : une vérification qui n'exécute pas l'installation des assets ne reproduit pas la CI.
- Démo sur demo : **non faite**, à faire (TASK-067).

## Actions du sprint 3

| # | Action | Responsable | Échéance | Critère mesurable | Priorité |
|---|--------|-------------|----------|-------------------|----------|
| 1 | Rendre la vérification avant push exécutable sans déplacer `.env.test` et y inclure l'installation des assets (ou reproduire la CI dans un conteneur propre) | dev | Avant le premier push du sprint 3 | Le script s'exécute de bout en bout sans permission bloquée ; il échoue sur un dépôt où `importmap:install` est retiré (testé) ; 0 échec CI dû à un écart local/CI au sprint 3 | Haute |
| 2 | Traiter avec la finance le risque de déduction par différence de US-008 (D5) : décider d'une parade (ex. figer ou arrondir la lecture quand l'effectif change, ou autre) ; un seuil plus haut seul ne suffit pas | dev | Avant le démarrage de la story qui touche au masquage, au plus tard à mi-sprint 3 | Décision de la finance consignée (ADR ou D5) ; test de déduction dans le temps (n puis n+1 personnes) ajouté et vert, ou risque accepté explicitement par écrit | Haute |
| 3 | Démontrer sur demo avant de clore le sprint : merge de la PR #5, déploiement, puis TASK-067 consignée dans `sprint-review.md` | dev | Avant la clôture du sprint 2 (au plus tard 2027-01-08) | URL demo répond 200 ; les 6 stories démontrées, colonne « Démontrée sur demo » renseignée ; même règle appliquée au sprint 3 : démo planifiée avant la fin du sprint | Haute |

## Temps passé par story (PT-08, TASK-030)

| US | Estimé | Passé |
|----|--------|-------|
| US-004 | 15,5 h | 37 min (worker 1, partagé avec US-005 et les transverses) |
| US-005 | 10,5 h | inclus dans le worker 1 (même horodatage de fin) |
| US-021 | 8,5 h | 40 min (worker 2, partagé avec US-006) |
| US-006 | 16,5 h | inclus dans le worker 2 (même horodatage de fin) |
| US-007 | 11,5 h | 48 min (worker 3, partagé avec US-008) |
| US-008 | 17,5 h | inclus dans le worker 3 (même horodatage de fin) |
| Transverses | 3 h | inclus dans le worker 1 |

> Méthode : le « Passé » d'une story = durée entre les horodatages `in-progress` et `review` de son historique dans `.bmad/sprint-status.yaml` (lecture seule ici, jamais modifié par ce calcul).

Limite : l'orchestrateur a écrit les statuts par worker, donc des stories d'un même worker partagent un horodatage (durée de 0 s si on applique la méthode telle quelle). Seule la durée **par worker** est fiable : ~37 min, ~40 min, ~48 min, soit ~125 min au total pour 83 h estimées (l'estimation en heures n'est pas comparable au temps réel des agents, déjà noté au sprint 1). Les durées sont calculées à partir de l'historique ; l'orchestrateur annonçait ~36 à 47 min.

## Suivi des actions du sprint 1

| # | Action | Résultat |
|---|--------|----------|
| 1 | Déployer demo et faire la démo | Faite au sprint 1 (2026-12-28, PR #2 et #3). Stockage `var/imports` partagé : raccourci toujours ouvert |
| 2 | Rouge d'abord pour les workers | **Tenue** : commit `test` avant `feat` vérifié dans `git log` pour 100 % des stories |
| 3 | Vérification avant push (`.env.test`, `KERNEL_CLASS`) | **Livrée mais jamais exécutée en conditions réelles** (déplace `.env.test`, bloqué par le classifieur de permissions) ; ne couvre pas l'installation des assets → reprise en action 1 |
| 4 | Mesurer le temps réel par story | **Faite** via l'historique, avec la limite ci-dessus (précision par worker) |
| 5 | Retirer CodeRabbit | **Faite** |

## ROTI

Un seul votant (dev) ; note à donner par la personne, non inventée ici : _à renseigner_.

## Dette à suivre

- CSRF sur `DELETE /api/v1/session` ; Foundry en dépendances de production ; clés étrangères inter-modules hors du mapping ORM ; stockage `var/imports` partagé ; tri de l'API par nom seulement (reportées du sprint 1).
- Indicateurs recalculés à la lecture ; écran Correspondances limité à 500 objets ; fichiers d'import sans purge (raccourcis de ce sprint).
