# Sprint 5 — Rétrospective

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2026-12-30 |
| Format | Starfish |
| Facilitateur | orchestrateur (Claude) |
| Participants | 1 PO + lanes d'agents (T, B, C, D, F, G, H) |

> « Peu importe ce que nous découvrons, nous comprenons et croyons sincèrement que chacun a fait du mieux qu'il pouvait, compte tenu de ce qu'il savait à ce moment-là, de ses compétences et capacités, des ressources disponibles, et de la situation. » — Norman Kerth

## Faits du sprint

- 28 points livrés sur 28 engagés (capacité 40), plus une pré-clôture non chiffrée (TASK-244 à 246).
- Qualité locale finale : 1 432 tests, couverture 96,21 %, 175 scénarios Behat. Suite passée de 4 min 41 à environ 2 min.
- Requête d'activité 195 ms → 0,9 ms (JIT de PostgreSQL déclenchée par des sous-requêtes corrélées).
- Le PO a demandé une pré-clôture (audits, mises à jour, optimisations, écarts aux maquettes) : elle a produit une lane de correctifs d'écran (F), une lane technique et sécurité (G) et une lane de jeu fictif (H).
- Écarts aux maquettes : le PO en avait constaté « pas mal » ; la fiche projet (US-040) est reportée au sprint 6.
- Incidents : deux coupures réseau ont interrompu des lanes ; les agents d'audit ont atteint leur limite de tours et ont dû être relancés ; conflits de fusion limités au `CHANGELOG.md` et à l'accueil (contrôleur et gabarit).
- Démonstration sur demo pas encore faite : objectif « sur demo » non atteint à la date de cette rétro.

## Observations

**Continuer**
- `Tools/verifier-avant-push.sh` après chaque fusion, test rouge avant chaque `feat`.
- Revue navigateur par l'orchestrateur : elle a trouvé l'en-tête de connexion mal centré et la page de connexion affichée à un utilisateur connecté.
- Audits en lecture seule déléguant les corrections à des lanes dédiées.

**Commencer**
- Intégrer la pré-clôture (audits, mises à jour, revue des écarts aux maquettes) au déroulé de chaque sprint, avant la PR, au lieu de la demander en fin de sprint.
- Vérifier le rendu mobile (375 px) avec un moyen fiable : le navigateur piloté ne peut ni redimensionner la fenêtre ni utiliser d'iframes (`X-Frame-Options`).
- Donner aux agents d'audit un budget de tours suffisant ou découper l'audit par périmètre.

**Arrêter**
- Livrer des écrans « à l'état vide » sans les comparer aux maquettes au moment de la story : la pré-clôture a dû reprendre les écarts de plusieurs sprints.

**Plus de**
- Jeu fictif réaliste (historique sur 8 semaines, dates relatives) : il a rendu les courbes et les alertes démontrables.
- Mesure avant optimisation : la cause des 195 ms (JIT) n'est apparue qu'à l'`EXPLAIN`.

**Moins de**
- Tests de performance en temps réel dans la suite parallèle : un test instable a dû être corrigé.
- Conflits sur le `CHANGELOG.md` : une entrée par lane au même endroit.

## Thèmes identifiés

1. **Écarts aux maquettes tardifs** (●●●●) : constatés par le PO en fin de sprint, un chantier entier (fiche projet) reporté.
2. **Vérification mobile et sombre incomplète** (●●●) : 375 px non vérifié, sombre comparé sur un seul écran.
3. **Fiabilité de l'outillage d'agents** (●●) : coupures réseau, limites de tours des audits.

## Discussion

**Écarts aux maquettes tardifs.** Pourquoi la fiche projet s'écarte-t-elle de la maquette ? Parce que les stories des sprints 3 et 4 ajoutent des sections à la fiche sans que personne ne compare l'ensemble à la maquette. Pourquoi sans comparaison ? Parce que chaque story est jugée sur ses critères d'acceptation, et que l'écart admis est consigné dans la fiche sans être additionné. Cause racine : pas de revue d'écarts à l'échelle de l'écran avant la fin du sprint.

## Actions du sprint 6

| # | Action | Responsable | Échéance | Critère mesurable (DoD) | Priorité |
|---|--------|-------------|----------|-------------------------|----------|
| 1 | Ajouter la pré-clôture au déroulé du sprint : audits (UX/UI, technique, sécurité), mises à jour et revue des écarts aux maquettes lancés à mi-sprint, puis relancés avant la PR | orchestrateur | Sprint 6, jour 5 | Rapports d'audit et liste d'écarts présents avant la PR ; ≤ 3 écarts de structure découverts par le PO à la revue | Haute |
| 2 | Mettre en place une vérification mobile : capture à 375 px (navigateur sans fenêtre contrainte, ou test Playwright en CI) des écrans livrés, clair et sombre | dev | Sprint 6 | Captures 375 px de tous les écrans du sprint jointes à la revue ; 0 défilement horizontal non voulu | Moyenne |
| 3 | Livrer US-040 (fiche projet en 5 blocs et sous-écrans dédiés) en comparant à la maquette à chaque lane | dev | Sprint 6 | 0 écart de structure à la revue navigateur de l'orchestrateur | Haute |

## Suivi des actions du sprint 4

| # | Action | Résultat |
|---|--------|----------|
| 1 | Fichiers d'agrégation découpés par module (TASK-193 à 195) | ✅ Fait ; la cible (≤ 1 fichier en conflit par fusion de lane) est tenue : les conflits ont été limités au `CHANGELOG.md` et à l'accueil, hors fichiers d'agrégation |
| 2 | Plages de migrations par lane et `php -l` (TASK-196) | ✅ Fait ; 0 migration en double, 0 erreur de syntaxe introduite par une fusion |
| 3 | Suite plus rapide (TASK-197 à 199) | ✅ Fait ; environ 2 min en local (cible : sous 5 min), délai Composer sous 600 s |
| — | Sprint 2, action 2 : décision finance D5 sur le masquage des coûts | ❌ Toujours en attente de la finance ; les seuils du CDC §10 restent aussi sans validation |

## Check-out

ROTI : à donner par le PO.

## Dette à suivre

- Reportée : CSRF sur `DELETE /api/v1/session` ; Foundry en dépendances de production ; clés étrangères hors du mapping ORM (`doctrine:schema:validate` non synchrone) ; stockage `var/imports` partagé ; fichiers d'import sans purge ; décision D5 ; ECharts complet (~1,1 Mo) ; décalage du jalon hors transaction du point hebdomadaire.
- Nouvelle : `prefers-reduced-motion` absent ; liste des projets en défilement horizontal à 375 px ; mode worker FrankenPHP à mesurer ; CI qualité en un seul job séquentiel ; noms de famille des profils ; page de connexion affichée à un utilisateur connecté ; colonne « fichier » vide dans les imports du jeu fictif ; liens « Staffing et ressources » et « Finance » sans écran.
