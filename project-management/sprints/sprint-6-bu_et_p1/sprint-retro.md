# Rétrospective — Sprint 6 « BU et P1 »

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2026-12-31 |
| Format | Starfish |
| Facilitateur | orchestrateur (Claude) |
| Participants | 1 PO + lanes d'agents (T, A, B, C, D, E, G, H, I) |

> « Peu importe ce que nous découvrons, nous comprenons et croyons sincèrement que chacun a fait du mieux qu'il pouvait, compte tenu de ce qu'il savait à ce moment-là, de ses compétences et capacités, des ressources disponibles, et de la situation. » — Norman Kerth

## Faits du sprint

- 30 points livrés (en revue) sur 30 engagés, capacité 40 ; 6 stories sur 6, 61 tâches dont 2 reportées (TASK-307, TASK-252).
- Qualité finale : 1 770 tests PHPUnit, couverture 96,45 %, 223 scénarios Behat, PHPStan max, Deptrac, `composer audit` et `importmap:audit` sans alerte ; Symfony 8.2.3.
- Mobile : 60 défauts au début du sprint, 0 à la fin (`Tools/verifier-mobile.sh`).
- Pré-clôture de mi-sprint faite (action 1 de la rétro 5) : 34 constats, 8 hauts tous corrigés.
- Incidents : deux lanes vertes séparément cassaient une fois combinées (constructeur de `FloatSourceAdapter`, fenêtre de ±2 ans du Behat Float) ; conflits de `CHANGELOG.md` à chaque fusion ; test instable « Tableau de suivi » corrigé ; la comparaison aux maquettes du coordinateur a encore trouvé des écarts après les lanes (nombres de la fiche, carte Finance périmée), corrigés par la lane I.
- Rouge d'abord non observé sur quelques scénarios Behat, écrits avec le code (US-040, US-020, US-024), noté par les workers.
- Objectif « démontré » en attente de TASK-307 sur demo.

## Observations

**🟢 Continuer**
- Pré-clôture à mi-sprint : les 8 constats hauts (Float simulé en production, texte non borné envoyé à l'IA, TJM contournant le masquage des coûts…) ont été corrigés avant la PR.
- Nouvelles dépendances installées seules avant les lanes (TASK-247) : aucune surprise de compatibilité PHP 8.6.
- Outil mobile `verifier-mobile.sh` : 60 → 0 défaut, mesurable.
- Comparaison aux maquettes par le coordinateur : elle a trouvé ce que les lanes n'avaient pas vu.
- Adaptateurs simulés par défaut, réels seulement si la clé existe : sûr et démontrable.

**🟡 Commencer**
- Un CHANGELOG par fragments, assemblé à la fin, au lieu d'une entrée par lane au même endroit.
- Lancer la vérification complète après chaque fusion de lane, pas à la fin : deux lanes vertes seules ont cassé une fois combinées.
- Comparer chaque écran à sa maquette dans la lane, au navigateur (outil Playwright), avant de la déclarer terminée.

**🔴 Arrêter**
- Écrire des scénarios Behat avec le code sans observer le rouge d'abord (US-040, US-020, US-024).
- Découvrir les écarts de structure après la fusion des lanes.

**⬆️ Plus de**
- Audits de sécurité tôt sur les fonctions qui sortent des données (IA, Float) : le rapport de mi-sprint a évité des défauts réels.
- Tests de non-régression sur les contrats partagés entre lanes (constructeurs d'adaptateurs, fenêtres de dates fixes).

**⬇️ Moins de**
- Conflits de `CHANGELOG.md` (récurrents depuis le sprint 5).
- Tests dépendant de la date du jour ou de fenêtres figées (test instable, fenêtre ±2 ans).

## Thèmes identifiés

Les votes sont à compléter par le PO ; le tableau ordonne les thèmes selon les faits du sprint.

1. **Intégration tardive des lanes** : deux lanes vertes cassées une fois combinées ; vérification complète seulement à la fin.
2. **Écarts aux maquettes encore tardifs** : trouvés par le coordinateur après les lanes, corrigés par la lane I.
3. **Conflits récurrents du CHANGELOG** : à chaque fusion, deux sprints de suite.
4. **Discipline du rouge d'abord** : quelques scénarios Behat sans rouge observé.

## Discussion

**Intégration tardive des lanes.** Pourquoi les deux lanes se sont-elles cassées ? Chacune était verte dans son worktree, mais l'une changeait le constructeur de `FloatSourceAdapter` et l'autre un Behat qui fixait une fenêtre de ±2 ans. Pourquoi vu à la fin ? La vérification complète n'est lancée qu'après le lot de fusions. Cause racine : aucune porte entre deux fusions ; l'erreur se découvre avec plusieurs lanes mélangées.

**Écarts aux maquettes.** Pourquoi encore des écarts après les lanes (nombres de la fiche, carte Finance périmée) ? Les lanes testent des critères d'acceptation, pas un écran contre sa maquette. Cause racine : la comparaison visuelle est faite par le coordinateur à la fin, pas dans la lane qui construit l'écran (même cause qu'au sprint 5, en plus petit).

**CHANGELOG.** Pourquoi un conflit à chaque fusion ? Chaque lane insère sous la même rubrique. Cause racine : un fichier unique, édité par toutes les lanes au même endroit.

## Actions du sprint 7

| # | Action | Responsable | Échéance | Critère mesurable (DoD) | Priorité |
|---|--------|-------------|----------|-------------------------|----------|
| 1 | CHANGELOG par fragments : un fichier par lane ou story, assemblé en fin de sprint | orchestrateur | Sprint 7, avant la première fusion de lane | 0 conflit de `CHANGELOG.md` sur les fusions de lanes du sprint 7 ; le changelog assemblé contient toutes les entrées | Moyenne |
| 2 | Lancer la vérification complète (`Tools/verifier-avant-push.sh`) après chaque fusion de lane, avant la suivante | orchestrateur | Sprint 7, dès la première fusion | 100 % des fusions suivies d'une vérification verte avant la fusion suivante ; 0 casse découverte à la fin du lot | Haute |
| 3 | Comparer chaque écran à sa maquette dans la lane, au navigateur (outil Playwright), avant fin de lane | dev (lane) | Sprint 7 | Capture de chaque écran livré à côté de sa maquette jointe à la lane ; 0 écart de structure trouvé par le coordinateur après fusion | Haute |

## Suivi des actions du sprint 5

| # | Action | Résultat |
|---|--------|----------|
| 1 | Pré-clôture au déroulé du sprint (audits UX/UI, technique, sécurité, mises à jour, écarts aux maquettes, à mi-sprint puis avant la PR) | ✅ Fait pour la mi-sprint (34 constats, 8 hauts tous corrigés, TASK-249) ; la relance avant la PR (TASK-250) est consignée par la présente revue. ⚠️ Cible « ≤ 3 écarts de structure découverts par le PO » : pas de retour du PO avant la démonstration ; le coordinateur en a encore trouvé après les lanes (lane I) |
| 2 | Vérification mobile à 375 px des écrans livrés, clair et sombre | ✅ Fait : `Tools/verifier-mobile.sh` (Playwright en Docker, 375 et 1 470 px, clair et sombre), 60 défauts → 0 |
| 3 | US-040 (fiche projet en 5 blocs et sous-écrans) en comparant à la maquette à chaque lane | ⚠️ Livrée (8 pts, en revue) ; la cible « 0 écart de structure à la revue navigateur » n'est tenue qu'après la lane I (nombres de la fiche) : les écarts ont été trouvés après coup, pas pendant la lane |
| — | Sprint 2, action 2 : décision finance D5 sur le masquage des coûts | ❌ Toujours en attente de la finance |

## Check-out

ROTI : à donner par le PO.

Verbatims :
- {à remplir par le PO}

## Dette à suivre

- Nouvelle (pré-clôture) : refactoring OCP des indicateurs BU (`IndicateurBu`, `ChiffreBuVue` à 235 lignes) ; lecture SQL de `collaborateur` depuis le contexte Projet ; constats de gravité basse.
- Écarts admis des stories : sous-lignes des tuiles BU, « Besoin » du staffing, marge à terminaison, cause d'échec de Float, écrans « Staffing et ressources » et « Finance ».
- Reportée des sprints précédents : décision D5 ; seuils du CDC §10 sans validation ; dette listée dans la rétro du sprint 5 (CSRF sur `DELETE /api/v1/session`, Foundry en production, clés étrangères hors mapping ORM, stockage `var/imports` partagé, ECharts complet, etc.), non revue ici.
- À décider par le PO : mention de fraîcheur dans l'en-tête de la coque.
