# Sprint 2 — Revue

Revue préparée le 2026-12-28, mise à jour après le merge de la PR #5 (`8cf24a0`) et la démonstration sur demo.

## Sprint Goal

> « L'import est fiable (correspondances, rejeu sans doublon) et le chef de projet lit sur la fiche l'atterrissage et les marges de son projet, et actualise son reste à faire, sur demo. »

**Atteint : ✅.** Les six stories sont livrées (29/29 points, critères 5/5 chacune) et démontrées sur demo le 2026-12-28 (TASK-067), après le merge de la PR #5 et le rechargement des données fictives.

## Démonstration

| US | Démontrée sur demo | Remarques |
|----|--------------------|-----------|
| US-004 | ✅ via l'API : `GET /api/v1/correspondances` 200 en administrateur, 403 en CP | Correspondances, anomalies `identifiant_inconnu`, écran Correspondances (limité à 500 objets), API réservée à l'administrateur. Preuves actuelles : tests et Behat en CI |
| US-005 | ✅ via l'API : même CSV clients importé deux fois, 2e import « Déjà appliqué, rien à écrire » | Rejeu par empreinte SHA-256, 409 sur import concurrent, tout ou rien. Fichiers d'import conservés sans purge |
| US-021 | ✅ via l'API : `PUT /api/v1/moi/preferences` sombre puis clair, thème renvoyé par `GET /api/v1/moi` | Thème clair par défaut, sombre conservé ; axe-core 0 violation dans les deux thèmes |
| US-006 | ✅ via l'API : indicateurs des 3 projets de Camille (vendu, consommé, RAF, atterrissage, dérive, avancement) | Indicateurs avec détail de formule ; indicateurs recalculés à la lecture ; euros reportés à US-008 |
| US-007 | ✅ via l'API : RAF de 30 j saisi sur un lot de PRJ-003 (201), repris dans les indicateurs | Live Component sous nonce de CSP ; parité écran/API (même handler) |
| US-008 | ✅ via l'API : PRJ-003 marge vendue 28 %, à terminaison 67,25 % ; PRJ-002 marge à terminaison masquée (moins de 3 personnes) | Marges et masquage au seuil de 3 personnes ; risque de déduction par différence ouvert (voir plus bas) |

**Limites de la démonstration** : faite via l'API, pas à l'écran (les écrans s'écartent des maquettes, voir plus bas). Deux incidents d'exploitation, corrigés :
- la commande de rechargement du README échouait (purge par `DELETE` contre des clés étrangères non mappées) : `--purge-with-truncate` ;
- lancée en root via `railway ssh`, elle a rendu `var/imports` illisible pour le serveur web (import en 500) : propriété rendue à `app`, commande passée sous `runuser -u app`.

**Écarts avec les maquettes** : les écrans livrés aux sprints 1 et 2 s'écartent nettement des maquettes (`design/maquettes/`), header et menu horizontal compris. Remarque du PO du 2026-12-28 : coller aux maquettes sauf contrainte de conception, compléter les maquettes manquantes dans la charte, et construire le front avec Symfony UX (Twig Components, Turbo, Stimulus, Live Components). À traiter au sprint 3.

## Stories livrées

| ID | Titre | Points | Critères | Démo sur demo | Statut |
|----|-------|--------|----------|---------------|--------|
| US-004 | Correspondance des identifiants et anomalies | 5 | 5/5 | ✅ | `done` |
| US-005 | Rejouer un import sans doublon | 3 | 5/5 | ✅ | `done` |
| US-021 | Thème clair par défaut, sombre conservé | 3 | 5/5 | ✅ | `done` |
| US-006 | Vendu, consommé, RAF, atterrissage | 5 | 5/5 | ✅ | `done` |
| US-007 | Saisir le reste à faire | 5 | 5/5 | ✅ | `done` |
| US-008 | Marges et masquage des coûts individuels | 8 | 5/5 | ✅ | `done` |

**Livré : 29/29 points (100 %)** sur 29 engagés (capacité ~30). Aucune story non terminée, aucun report.

## Métriques

| Métrique | Valeur | Remarque |
|----------|--------|----------|
| Points engagés / livrés | 29 / 29 | Sprint 1 : 18 livrés (vélocité +11) |
| Taux de complétion | 100 % | Stories `done`, démontrées sur demo |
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
