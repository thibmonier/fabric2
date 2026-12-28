# Sprint 2 — Revue

Revue préparée le 2026-12-28 (sprint non clos : PR #5 en brouillon, CI verte 3/3, merge en attente).

## Sprint Goal

> « L'import est fiable (correspondances, rejeu sans doublon) et le chef de projet lit sur la fiche l'atterrissage et les marges de son projet, et actualise son reste à faire, sur demo. »

**Atteint : ⚠️ partiellement.** Les six stories sont livrées (29/29 points, critères 5/5 chacune, en `review`), mais la partie « sur demo » n'est pas atteinte : la démonstration sur demo **n'a pas eu lieu** (TASK-067, à faire après le merge sur `main`, car demo se déploie depuis `main`). Le but ne sera atteint qu'une fois cette démo faite et consignée.

## Démonstration

| US | Démontrée sur demo | Remarques |
|----|--------------------|-----------|
| US-004 | À faire (TASK-067, après merge) | Correspondances, anomalies `identifiant_inconnu`, écran Correspondances (limité à 500 objets), API réservée à l'administrateur. Preuves actuelles : tests et Behat en CI |
| US-005 | À faire (TASK-067, après merge) | Rejeu par empreinte SHA-256, 409 sur import concurrent, tout ou rien. Fichiers d'import conservés sans purge |
| US-021 | À faire (TASK-067, après merge) | Thème clair par défaut, sombre conservé ; axe-core 0 violation dans les deux thèmes |
| US-006 | À faire (TASK-067, après merge) | Indicateurs avec détail de formule ; indicateurs recalculés à la lecture ; euros reportés à US-008 |
| US-007 | À faire (TASK-067, après merge) | Live Component sous nonce de CSP ; parité écran/API (même handler) |
| US-008 | À faire (TASK-067, après merge) | Marges et masquage au seuil de 3 personnes ; risque de déduction par différence ouvert (voir plus bas) |

## Stories livrées

| ID | Titre | Points | Critères | Démo sur demo | Statut |
|----|-------|--------|----------|---------------|--------|
| US-004 | Correspondance des identifiants et anomalies | 5 | 5/5 | ⏳ à faire | En `review` |
| US-005 | Rejouer un import sans doublon | 3 | 5/5 | ⏳ à faire | En `review` |
| US-021 | Thème clair par défaut, sombre conservé | 3 | 5/5 | ⏳ à faire | En `review` |
| US-006 | Vendu, consommé, RAF, atterrissage | 5 | 5/5 | ⏳ à faire | En `review` |
| US-007 | Saisir le reste à faire | 5 | 5/5 | ⏳ à faire | En `review` |
| US-008 | Marges et masquage des coûts individuels | 8 | 5/5 | ⏳ à faire | En `review` |

**Livré : 29/29 points (100 %)** sur 29 engagés (capacité ~30). Aucune story non terminée, aucun report.

## Métriques

| Métrique | Valeur | Remarque |
|----------|--------|----------|
| Points engagés / livrés | 29 / 29 | Sprint 1 : 18 livrés (vélocité +11) |
| Taux de complétion | 100 % | Livré = en `review` ; la démo reste due |
| Tests (`composer quality`, local, Docker) | 595 tests PHPUnit, 55 scénarios Behat | Vérifié après chaque worker |
| Couverture | 96,5 % | Chiffre rapporté par les workers, non revérifié ici |
| Mutation | Formules et politique de masquage à 100 %, 0 mutant survivant | Chiffre rapporté par les workers, non revérifié ici |
| « Rouge d'abord » | 100 % des stories | Vérifié dans `git log` (commit `test` avant chaque `feat`) |
| CI (PR #5) | 3/3 vérifications vertes | Un échec au premier push, corrigé en une tentative |
| Bugs découverts / corrigés | Non suivis | Aucun registre de bugs ce sprint |

Burndown détaillé non produit : les stories sont passées en `review` par lots de worker, un burndown journalier n'aurait pas de sens (tout s'est fait le 2026-12-28).

## Incident CI

Premier push : la CI échoue (paquets importmap non installés, car Composer n'exécute pas les auto-scripts à l'installation ; le Live Component sans Stimulus renvoyait 500). Corrigé en une tentative par `fix(ci): installer les paquets importmap avant les tests` ; CI verte ensuite.

## Écarts et raccourcis assumés

- Indicateurs recalculés à la lecture (pas d'événement `ResteAFaireSaisi`).
- Reste à faire valorisé au coût moyen du consommé ; achats absents = 0.
- Écran Correspondances limité à 500 objets.
- Fichiers d'import conservés sans purge.
- Euros de US-006 reportés à US-008.
- `memory_limit` PHPUnit à 512 Mo.
- Stockage `var/imports` partagé web/worker : raccourci accepté pour demo, à traiter avant la prod (hérité du sprint 1).

## Risque de sécurité ouvert

Masquage de US-008 au seuil de 3 personnes : deux lectures successives (3 puis 4 personnes dans le consommé) permettent de déduire le coût de la personne ajoutée. Comportement testé et documenté. Relever le seuil **ne ferme pas** cette attaque par différence dans le temps : elle existe à tout seuil quand l'effectif passe de n à n+1. À traiter comme risque (voir action 2 de la rétro), décision de la finance (D5) attendue.

## Retours à collecter à la démo (non encore recueillis)

1. Les formules et le détail affiché sont-ils ceux que la finance attend (D5) ?
2. Le seuil de masquage et la parade à la déduction par différence conviennent-ils ?
3. Le thème clair par défaut est-il conforme aux attentes ?
4. Priorité du sprint 3 : US-009 (échéancier) et US-010 (staffing).

Aucun retour de partie prenante à ce jour : rien n'est consigné comme reçu.

## Décisions et suite

- Merge de la PR #5 après GO humain ; puis démo sur demo (TASK-067) et consignation ici avant de clore le sprint.
- Backlog : US-009 et US-010 restent prévues au sprint 3.
