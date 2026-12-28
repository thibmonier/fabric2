# Sprint 3 — Rétrospective (Starfish)

> Directive : chacun a fait de son mieux avec ce qu'il savait au moment des faits.

Rétrospective faite le 2026-12-28, sprint **non clos** (PR #9 en brouillon, démo sur demo du sprint 3 non faite). Aucune clôture ici : `/bear-workflow:retro 3 --close` reste à lancer.

## Informations

| Attribut | Valeur |
|----------|--------|
| Format | Starfish |
| Facilitateur | orchestrateur |
| Participants | 1 (dev/orchestrateur) ; le PO a validé les maquettes mais n'a pas contribué à cette rétro |

Aucun verbatim d'autre membre : il n'y en a pas.

## Faits du sprint

- Engagement : 56 points, 12 stories (US-026 à US-037), dépassement assumé par le PO.
- Qualité : couverture 95,8 %, 733 tests, 92 scénarios Behat.
- Les maquettes manquantes ont été produites dans le canvas puis **validées par le PO avant l'intégration** : cela a débloqué 4 stories.
- 9 stories menées par 3 lanes en parallèle, dans des worktrees git, chacune avec son propre projet docker compose : ~27 min par lane. La fusion n'a eu de conflits que dans `CHANGELOG.md`, `behat.dist.php`, `app.css` et un commentaire.
- Incidents :
  - les worktrees partaient de `main` et non de la branche du sprint : chaque worker a dû faire un fast-forward ; **détecté par un worker, pas par l'orchestrateur** ;
  - une étape Behat définie deux fois par deux lanes (ambiguïté) : vue **seulement à la fusion** ;
  - les workers n'avaient pas de navigateur (certificat local refusé) : la comparaison visuelle a été faite par l'orchestrateur via un aperçu HTTP sur le port 8080 ; 4 écarts trouvés et corrigés ;
  - un script interne de mise à jour du statut a cassé le YAML pour la dernière story (regex) : corrigé.

## Observations

```
🟢 CONTINUER
- Produire et faire valider les maquettes manquantes avant d'intégrer (4 stories débloquées)
- Rouge d'abord : commit `test` avant `feat` visible dans `git log` pour les stories du sprint
- Lanes parallèles isolées (worktree + projet docker compose propre) : ~27 min par lane, peu de conflits de fusion
- Comparaison visuelle côte à côte avec la maquette avant la revue (4 écarts corrigés)

🟡 COMMENCER
- Créer les worktrees depuis la branche du sprint, avec une vérification du point de départ avant tout travail
- Donner aux workers un aperçu HTTP partagé (port 8080) pour qu'ils comparent eux-mêmes avec la maquette
- Préfixer les étapes Behat par écran pour éviter les doublons entre lanes
- Valider les scripts de mise à jour du statut sur le YAML (relecture/validation après écriture)

🔴 ARRÊTER
- Laisser le point de départ des worktrees au défaut (`main`)
- Découvrir les collisions d'étapes Behat à la fusion
- Réserver la comparaison visuelle à l'orchestrateur seul (goulot d'étranglement, workers sans retour visuel)
- Modifier le YAML de statut par regex sans contrôle

⬆️ PLUS DE
- Détection par les workers de ce que l'orchestrateur ne voit pas (le fast-forward l'a montré)
- Contrôles de cohérence avant fusion (étapes Behat, fichiers partagés : CHANGELOG, behat.dist.php, app.css)

⬇️ MOINS DE
- Fichiers partagés modifiés par plusieurs lanes (conflits CHANGELOG, behat.dist.php, app.css)
- Dette de suivi des actions reportées d'un sprint à l'autre (voir le suivi ci-dessous)
```

## Thèmes identifiés

### Thème 1 : Mise en place du parallélisme
- Worktrees partis de `main` ; détecté par un worker.
- Étape Behat dupliquée entre deux lanes, vue à la fusion.
- Conflits limités à quatre fichiers partagés.

### Thème 2 : Vérification visuelle sans navigateur côté workers
- Certificat local refusé : pas de navigateur pour les workers.
- Orchestrateur seul pour comparer avec les maquettes (4 écarts).

### Thème 3 : Outillage fragile
- Script de statut cassé par une regex sur la dernière story.
- Actions du sprint 2 non tenues (voir ci-dessous).

## Discussion

**Problème 1 — worktrees sur `main`.**
5 pourquoi : 1. Pourquoi les workers ont-ils travaillé sur un mauvais socle ? → les worktrees partent de `main`. 2. Pourquoi ? → la création de worktree n'a pas indiqué de base. 3. Pourquoi ? → rien ne contrôle la base. 4. Pourquoi ? → la consigne de lancement ne l'exige pas. 5. **Cause racine** : pas de contrôle de la base à la création des lanes.
Solution : créer depuis la branche du sprint et vérifier le point de départ (action 1).

**Problème 2 — étape Behat en double.**
Cause racine : les étapes sont globales et nommées sans écran ; deux lanes ont défini la même phrase. Solution : préfixe par écran (action 3).

**Problème 3 — comparaison visuelle.**
Cause racine : certificat local refusé, donc pas de navigateur côté worker ; l'aperçu HTTP existait mais n'était mis à disposition que de l'orchestrateur. Solution : le partager aux workers (action 2).

## Actions du sprint 4

Trois actions SMART, échéance sprint 4 (début 2027-01-11 selon le calendrier du sprint 3 ; à confirmer au `/bear-workflow:start 4`).

| # | Action | Responsable | Échéance | Critère mesurable (DoD) | Priorité |
|---|--------|-------------|----------|-------------------------|----------|
| 1 | Créer les worktrees des lanes depuis la branche du sprint et contrôler le point de départ à la création | orchestrateur | Sprint 4 (dès le premier lancement de lanes) | 100 % des worktrees du sprint 4 ont pour base le HEAD de la branche du sprint (vérifié par `git merge-base` à la création) ; 0 fast-forward manuel requis côté worker | Haute |
| 2 | Mettre à disposition des workers un aperçu HTTP partagé (port 8080) pour la comparaison visuelle avec la maquette | orchestrateur | Sprint 4 (avant le lancement des lanes d'écrans) | Chaque fiche de story d'écran liste les écarts observés par le worker lui-même ; ≤ 1 écart restant relevé par l'orchestrateur à la revue visuelle (contre 4 au sprint 3) | Haute |
| 3 | Préfixer les étapes Behat par écran (ex. « Sur la fiche projet, … ») | PO (règle d'écriture des critères) avec l'orchestrateur | Sprint 4 (rédaction des critères Gherkin) | 0 `Ambiguous step` à la fusion des lanes du sprint 4 ; contrôle d'unicité des étapes avant fusion | Moyenne |

Reste aussi à ouvrir (sans action nouvelle numérotée) : valider le YAML de statut après chaque écriture scriptée.

## Suivi des actions du sprint 2

| # | Action | Responsable | Résultat |
|---|--------|-------------|----------|
| 1 | Rendre la vérification avant push exécutable avec les assets | dev | ❌ **Non fait.** `Tools/verifier-avant-push.sh` n'a pas été modifié depuis le sprint 2 (dernier commit `8cf24a0`) : il déplace toujours `.env.test` et n'exécute pas `importmap:install`. Aucune preuve qu'il ait tourné de bout en bout. Pas d'échec CI dû à un écart local/CI constaté dans les faits fournis, mais le critère « échoue sans `importmap:install` » n'est pas rempli. À reprendre |
| 2 | Masquage US-008 et décision finance D5 | dev | ⚠️ **Partiel.** Le masquage est livré et testé (CHANGELOG, test de déduction), et la liste affiche la marge masquée avec un cadenas et une note (US-031). Mais **aucune décision de la finance consignée** : D5 reste « Proposé » dans le PRD et le risque de déduction par différence (n puis n+1 personnes) n'est ni parée ni acceptée par écrit. Risque ouvert |
| 3 | Démontrer sur demo avant la clôture | dev | ✅ **Fait pour le sprint 2** : PR #5 mergée, démo sur demo le 2026-12-28 (TASK-067), consignée dans `sprint-review.md` du sprint 2, sprint clos via la PR #6. ⚠️ Pour le sprint 3, la démo n'est **pas encore faite** (PR #9 en brouillon) : à planifier avant la clôture |

Ces deux actions non tenues (1 et 2) sont reportées en sprint 4 hors des trois nouvelles actions : l'action 1 du sprint 2 est à reprendre par le dev, la décision D5 est à obtenir de la finance, via le PO.

## Check-out

ROTI : un seul votant ; note à donner par la personne, non inventée ici : _à renseigner_.

## Dette à suivre

- Reportée du sprint 1 et 2 : CSRF sur `DELETE /api/v1/session` ; Foundry en dépendances de production ; clés étrangères inter-modules hors du mapping ORM ; stockage `var/imports` partagé ; tri de l'API par nom seulement ; indicateurs recalculés à la lecture ; écran Correspondances limité à 500 objets ; fichiers d'import sans purge.
- Nouvelle : certificat local refusé par les navigateurs des workers.
