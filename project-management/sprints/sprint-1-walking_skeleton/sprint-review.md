# Sprint 1 — Revue

Date de préparation : 2026-12-28 (revue prévue le 2027-01-08). Source des statuts : `.bmad/sprint-status.yaml`. Branche `feature/sprint-1-walking_skeleton`, PR [#1](https://github.com/thibmonier/fabric2/pull/1) ouverte (32 commits depuis `main`, aucune décision de revue à ce jour).

## Objectif du sprint

Un administrateur importe un CSV fictif et un chef de projet voit, avec ses seuls droits, la liste de ses projets et leur consommé, à l'écran comme dans l'API, sur l'environnement demo.

## Atteinte de l'objectif : ⚠️ PARTIELLEMENT

L'objectif est atteint **hors déploiement**. En local (Docker) et en CI, un administrateur importe le CSV fictif et Camille (chef de projet) voit ses 3 projets avec leur consommé, à l'écran et dans l'API, avec les mêmes droits (scénarios Behat de parité écran/API).

L'objectif parle de l'environnement **demo** : il n'est pas atteint. TASK-005 (déploiement Railway) est bloquée : elle demande une action humaine (compte et secrets). TASK-027 (démonstration sur demo) l'est donc aussi. Rien n'a été vu sur demo.

## Engagement et livraison

Engagement : 18 points, 3 stories. Le périmètre a été réduit le 28/12 depuis 29 points : US-004 (5), US-005 (3) et US-021 (3) sont retournées au backlog et passent en tête du sprint 2, pour une capacité d'environ 55 h.

| ID | Titre | Points | Statut | CA | Tâches | Démo sur demo |
|----|-------|--------|--------|----|--------|---------------|
| US-001 | Connexion par profil simulé et coque d'accueil | 5 | review | 5/5 | 6/6 | ❌ |
| US-002 | Import CSV au format commun (projets et temps) | 8 | review | 5/5 | 9/9 | ❌ |
| US-003 | Liste de mes projets avec consommé, mêmes droits à l'écran et dans l'API | 5 | review | 5/5 | 5/6 (TASK-027 bloquée) | ❌ |

Les 3 stories sont **en `review`** : implémentées, critères d'acceptation validés, en attente de revue humaine et de merge. Aucune n'est `done`.

- Points implémentés et validés : 18/18. Points acceptés (`done`) : 0/18, tant que la PR #1 n'est pas relue et fusionnée et que la démo n'a pas eu lieu.
- Tâches : 25/27 faites. Non faites : TASK-005 (déploiement Railway) et TASK-027 (démo sur demo), toutes deux `blocked`.
- Vélocité : à ne consigner qu'après acceptation. Premier sprint, aucune tendance.

## Stories non terminées / reportées

| Élément | Avancement | Raison | Action |
|---------|------------|--------|--------|
| TASK-005 Déploiement demo (Railway) | 0 % | Compte et secrets Railway à fournir par une personne | À débloquer en premier ; prérequis de la démo |
| TASK-027 Démonstration sur demo | revue et export OpenAPI faits, démo non faite | Dépend de TASK-005 | Faire la démo dès que demo est déployé |
| US-004, US-005, US-021 | non démarrées | Retirées du sprint le 28/12 (capacité) | Têtes du sprint 2 |

## Qualité (vérifications locales Docker)

| Mesure | Valeur |
|--------|--------|
| Tests PHPUnit | 215 verts |
| Couverture | 95,5 % (seuil 80 %) |
| Behat | 24 scénarios |
| PHPStan | niveau max, OK |
| PHP-CS-Fixer | PER-CS, OK |
| Deptrac | 0 violation |
| Infection | MSI 97 % |
| CI de la PR #1 | verte après correction de `KERNEL_CLASS` ; à la préparation, 1 contrôle passé (GitGuardian), 2 en cours (Image Docker, Qualité/tests/sécurité des dépendances), 0 échec |

Temps réel passé : **non mesuré par tâche** (exécution par agents IA en une journée, le 28/12). Aucune comparaison estimé/réel n'est donnée ici.

## Incidents

1. CI bloquée par la facturation GitHub : le dépôt a été rendu public (le propriétaire a confirmé que rien n'y est secret).
2. `.gitignore` excluait `.env.test` : `KERNEL_CLASS` manquait en CI. Corrigé en le déclarant dans `phpunit.dist.xml` (`2ca5db9`).
3. Estimateur de coût cassé sous locale française : contourné par `LC_ALL=C`.

## Points à examiner en revue de code

| # | Point | Nature |
|---|-------|--------|
| 1 | Pas de protection CSRF sur `DELETE /api/v1/session` | Raccourci assumé (`shortcut`) ; à traiter avant tout vrai usage |
| 2 | Foundry installé en dépendances de production | À déplacer en `require-dev` ou à justifier |
| 3 | Clés étrangères inter-modules hors du mapping ORM | Refuser tout futur `doctrine:migrations:diff` qui les supprimerait |
| 4 | Stockage `var/imports` non partagé entre web et worker en production | Bloquant pour le déploiement multi-conteneurs (lié à TASK-005) |
| 5 | API projets triée par nom seulement (l'écran trie aussi par client et consommé) | Écart écran/API à trancher |
| 6 | US-003 : le worker n'a pas écrit les tests rouge d'abord | Écart au TDD (règle 07), signalé dans la rétrospective |

## Démonstration

À faire sur l'environnement demo une fois TASK-005 débloquée. Rien n'a été démontré à ce jour.

| US | Démontrée | Remarques |
|----|-----------|-----------|
| US-001 | ❌ non (demo indisponible) | Prête en local : connexion en tant que Camille, Dominique, administrateur |
| US-002 | ❌ non | Prête en local : dépôt de `fixtures/csv/`, suivi du lot, anomalies |
| US-003 | ❌ non | Prête en local : `/projets` de Camille (3 projets), tri, page projet, API, 403 hors périmètre |

### Ordre de démo suggéré (~15 min)

1. **US-001 (~3 min)** : se connecter comme administrateur, montrer la coque et l'accueil propre au profil.
2. **US-002 (~6 min)** : déposer le jeu fictif, suivre le statut du lot, montrer les anomalies.
3. **US-003 (~6 min)** : se connecter comme Camille, afficher ses 3 projets et leur consommé, trier, ouvrir un projet, puis appeler l'API avec la même session et comparer ; montrer qu'un projet hors périmètre est refusé (403).

```gherkin
Given l'administrateur a importé le jeu fictif
When Camille ouvre /projets
Then elle voit ses 3 projets et leur consommé
And GET /api/v1/projets renvoie les mêmes projets
And un projet d'un autre périmètre répond 403
```

## Retours du Product Owner

À recueillir à la revue. Questions proposées :

1. Le périmètre réduit (3 stories) et l'objectif « sur demo » conviennent-ils, ou le sprint est-il à considérer comme non atteint tant que demo n'est pas déployé ?
2. L'écran et l'API doivent-ils trier de la même façon (point 5) ?
3. Quelles priorités pour le sprint 2 (US-004, US-005, US-021 en tête) ?

Notes de session :

- Retours reçus :
- Nouvelles demandes :
- Décisions :

## Prochaines étapes

1. Fournir le compte et les secrets Railway, puis faire TASK-005 et TASK-027.
2. Relecture humaine et merge de la PR #1 (CI à confirmer verte), puis passage des 3 stories en `done`.
3. Rétrospective (`/bear-workflow:retro 1`) puis planification du sprint 2 ; recalibrer la capacité.

## Mise à jour du 2026-12-28 : démonstration sur demo

Déploiement Railway en place (PR #2, `85410e0`, configuration `.railway/railway.ts`). Démonstration validée par le
Product Owner sur l'environnement demo : l'administrateur importe les 5 CSV fictifs (statut « appliqué », 0 anomalie),
le CP `camille-cp` voit ses 3 projets avec leur consommé, le DP `dominique-dp` voit les 12. **Objectif du sprint atteint.**
TASK-005 et TASK-027 passent à `done`.
