# Rétrospective — Sprint 7 « Staffing et finance »

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2027-01-01 |
| Format | Starfish |
| Facilitateur | orchestrateur (Claude) |
| Participants | 1 PO + lanes d'agents (T, E, A, B, C, D, F à K) |

> « Peu importe ce que nous découvrons, nous comprenons et croyons sincèrement que chacun a fait du mieux qu'il pouvait, compte tenu de ce qu'il savait à ce moment-là, de ses compétences et capacités, des ressources disponibles, et de la situation. » — Norman Kerth

## Faits du sprint

- 23 points livrés (en revue) sur 26 engagés, capacité 40 ; 8 stories sur 9 ; US-043 en cours (TASK-344, essai réel sur demo, reportée avec TASK-376).
- Lanes : T, E, A, B, C, D, puis F et G (alignement sur les maquettes), H (audits), I (tests indépendants de la date), J et K (décisions du PO du 01/01/2027).
- Incidents : conflits de fusion (menu, droits, `openapi.json`, `_instanceof` dupliqué dans `services.yaml`, changelog) ; lanes livrées sans comparaison visuelle, corrigées par deux lanes (F, G) ; tests dépendants de la date cassés au 1er janvier (horloge figée) ; test de performance à 202 ms sous couverture (budget élargi de 50 % sous pcov) ; deux audits arrêtés à leur limite de tours sans rapport ; plusieurs workers partis d'une base ancienne (8ba1cec), recalés par fast-forward.
- `var/fusions.log` : 6 fusions sur 10 enregistrées en échec (3 échecs de vérification, fusion conservée ; 3 conflits de fusion), 4 vertes du premier coup.
- Audit de sécurité : 0 haute ; la moyenne (CA produit visible à l'administrateur sur Finance) est corrigée par la lane K.

## Observations

**🟢 Continuer**
- Outillage de la lane T livré avant les autres lanes : fragments de changelog, script de fusion avec vérification, création de worktree, comparaison à la maquette.
- Pré-clôture à mi-sprint puis avant la PR : l'audit a trouvé la vraie faille (CA produit sur Finance).
- Tests de caractérisation avant le refactoring (US-049) : aucun changement visible.
- Adaptateurs simulés par défaut, commutateur explicite `FLOAT_ACTIF` : le mauvais jeton n'a rien cassé.

**🟡 Commencer**
- Partir de la bonne base : créer chaque worktree depuis la tête de la branche du sprint (plusieurs workers sont partis de 8ba1cec).
- Borner les audits : un rapport partiel écrit tôt plutôt que pas de rapport à la limite de tours.
- Figer l'horloge dès la création d'un test qui dépend d'une date, et vérifier les lectures SQL (`now()` du serveur).

**🔴 Arrêter**
- Déclarer une lane terminée sans capture de l'écran à côté de sa maquette (F et G en sont la conséquence).
- Déclarer à la main les services dans `services.yaml` quand un attribut existe (`_instanceof` dupliqué).

**⬆️ Plus de**
- Décisions du PO consignées dans la fiche avec leur date (J, K) : elles ont évité les allers-retours.
- Audits de sécurité sur les droits des nouveaux écrans : masquage par profil vérifié sur chaque endpoint.

**⬇️ Moins de**
- Conflits sur les fichiers partagés (menu, droits, `openapi.json`, `services.yaml`).
- Budgets de performance mesurés sous couverture (202 ms) : mesurer aussi sans couverture et fixer un seuil explicite.

## Thèmes identifiés

Les votes sont à compléter par le PO ; le tableau ordonne les thèmes selon les faits du sprint.

1. **Comparaison à la maquette encore trop tardive** : écrans livrés sans comparaison visuelle, deux lanes de correction.
2. **Fichiers partagés et bases anciennes** : conflits à chaque fusion, workers partis de 8ba1cec.
3. **Tests fragiles face au temps** : la date du jour a cassé les suites au 1er janvier.
4. **Audits interrompus** : deux audits sans rapport.

## Discussion

**Comparaison à la maquette.** Pourquoi deux lanes de correction ? L'outil `comparaison-maquette.mjs` existait mais n'était pas une condition de fin de lane. Cause racine : la comparaison reste un conseil, pas une porte.

**Conflits.** Pourquoi encore des conflits alors que le changelog est en fragments ? Le changelog n'a plus posé de conflit bloquant, mais le menu, les droits, `openapi.json` et `services.yaml` sont édités par plusieurs lanes. Cause racine : des fichiers de configuration uniques, sans ordre d'intégration outillé, et des worktrees créés d'une base ancienne.

**Temps et audits.** Les tests lisaient la date réelle ; les audits n'ont pas de limite adaptée à la taille du périmètre. Cause racine : aucune règle ne demande d'écrire un rapport partiel avant la limite.

## Actions du sprint 8

| # | Action | Responsable | Échéance | Critère mesurable (DoD) | Priorité |
|---|--------|-------------|----------|-------------------------|----------|
| 1 | Faire de la comparaison à la maquette une porte de fin de lane : la capture `comparaison-maquette.mjs` est jointe à la lane | orchestrateur | Sprint 8, avant la première fusion | 100 % des lanes d'écran fusionnées avec leur capture ; 0 lane de correction d'alignement | Haute |
| 2 | Créer les worktrees avec `creer-worktree-lane.sh` depuis la tête de la branche et refuser la fusion d'une lane dont la base est ancienne | orchestrateur | Sprint 8, dès la première lane | 0 worker recalé par fast-forward ; conflits sur `services.yaml` et `openapi.json` ≤ 1 par sprint | Moyenne |
| 3 | Rapport d'audit écrit en deux temps : constats dès le premier tiers du budget de tours, complétés ensuite | orchestrateur | Sprint 8, audit de mi-sprint | 2 audits sur 2 (sécurité, technique) avec un rapport, même partiel | Moyenne |

## Suivi des actions du sprint 6

| # | Action | Résultat |
|---|--------|----------|
| 1 | CHANGELOG en fragments (TASK-308) | ✅ Fait : `changelog.d/` et `Tools/assembler-changelog.sh` (lane T), assemblés en fin de sprint (commit b63c3e6) ; les conflits restants portent sur d'autres fichiers partagés (menu, droits, `openapi.json`, `services.yaml`). Le conflit de changelog cité parmi les incidents est à rapprocher du journal des fusions (non tranché). |
| 2 | Vérification complète après chaque fusion de lane (TASK-309) | ✅ Fait : `Tools/fusionner-lane.sh` lance la vérification après chaque fusion et journalise dans `var/fusions.log`. ⚠️ 6 fusions sur 10 ont échoué (3 vérifications, 3 conflits), mais à la fusion même, non à la fin du lot. |
| 3 | Comparaison écran / maquette dans chaque lane (TASK-310) | ⚠️ Outil livré (`Tools/comparaison-maquette.mjs`), mais des lanes sont arrivées sans comparaison visuelle : deux lanes de correction (F, G). Cible « 0 écart trouvé par le coordinateur après fusion » non tenue. |
| — | Sprint 2, action 2 : décision finance D5 | ❌ Toujours en attente (statuts de la marge en constantes). |

## Check-out

ROTI : 5/5 (PO, 01/01/2027).

Verbatims :
- {à remplir par le PO}

## Dette à suivre

- Constats non traités : UX 10, 12, 13 ; bouton « Remplir le point hebdomadaire » ; technique 4 et 5 ; trois lectures SQL sur `now()` du serveur ; état « Aucune donnée à afficher » de Finance pour l'administrateur ; jeu fictif à 4 clients.
- Écarts admis des stories (fiches US-046 à US-048), seuils de la marge en constantes (D5).
- Optimisations : PHPUnit parallèle ou runner plus gros, image de production Alpine, axe-core en CI ; PostgreSQL 18/19 à décider à part.
- Reportées : TASK-344 (essai réel des connecteurs), TASK-376 (démonstration).
