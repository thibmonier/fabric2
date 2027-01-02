# Rétrospective — Sprint 8 « Alertes et dashboards »

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2027-01-02 |
| Format | Starfish |
| Facilitateur | orchestrateur (Claude) |
| Participants | 1 PO + lanes d'agents (T, A, B, C, D, E, F, G) |

> « Peu importe ce que nous découvrons, nous comprenons et croyons sincèrement que chacun a fait du mieux qu'il pouvait, compte tenu de ce qu'il savait à ce moment-là, de ses compétences et capacités, des ressources disponibles, et de la situation. » — Norman Kerth

## Faits du sprint

- 32 points livrés (en revue) sur 37 engagés, capacité 40 ; 11 stories sur 13 ; US-059 partielle (« Marge perdue », décision du PO) ; US-043 bloquée (jeton Float ; Anthropic vérifié joignable).
- Lanes : T (outillage, fusionnée la première), B et D (backend), A, C, E, F (écrans), G (corrections d'audit).
- `var/fusions.log` : 8 fusions, 6 vertes, 1 conflit de fusion (lane B), 1 refusée par la garde de comparaison aux maquettes (lane A : maquettes sombres mal nommées, corrigé puis fusionnée). Sprint 7 : 4 vertes sur 10.
- Pré-clôture : 0 constat critique ou haut aux trois audits (sécurité, technique, UX) ; constats moyens corrigés par la lane G ; hadolint 2.20.0 ; 2 500 tests, 347 scénarios Behat, couverture 94,92 %, axe-core 0 violation, vérification mobile 0 défaut.
- Incidents et limites : plantages FrankenPHP (code 139) en dev sans cause trouvée ; script de suivi du dossier de travail disparu en cours de sprint ; dashboard Projets sans filtre 23 → 43 ms ; autres écrans projet encore en 403 hors périmètre ; démonstration (TASK-479) à faire après le merge.

## Observations

**🟢 Continuer**
- Outillage de la lane T fusionné en premier : la garde de comparaison aux maquettes a bloqué une fusion réelle (lane A) avant qu'elle n'atteigne la branche.
- Pré-clôture à mi-sprint puis avant la PR, avec rapports d'audit écrits (quatre sur quatre) : 0 constat haut, moyens corrigés dans une lane dédiée (G).
- Décisions du PO consignées avec leur date dans `sprint-goal.md` (périmètre, maquettes, accueil) : peu d'allers-retours.
- Écarts admis consignés dans chaque fiche, sections « Écarts admis avec la maquette » : l'audit UX a pu les distinguer des vrais oublis.

**🟡 Commencer**
- Lister dans la fiche, avant « en revue », chaque écran de la maquette de la tâche UX avec son état (livré ou écart admis) : la confrontation par profil de l'US-061 n'a été vue qu'à l'audit.
- Décider avant le démarrage du sprint les points de calcul qui touchent un chiffre déjà affiché (« Marge perdue ») : ils ont laissé une story partielle.
- Relever `docker inspect` (`ExitCode`, `OOMKilled`) et `docker events` à chaque arrêt du conteneur de dev.

**🔴 Arrêter**
- Nommer les maquettes sombres autrement que leur version claire (refus de la lane A ; audit UX : maquettes `*-sombre` absentes pour les dashboards).
- Laisser un outil de suivi hors du dépôt ou sans sauvegarde : le script de suivi du dossier de travail a disparu en cours de sprint.

**⬆️ Plus de**
- Tests de cohérence entre écran, API et dashboard (`CoherenceAccueilDashboardsTest`, tests de parité) : ils ont montré l'écart de la « Marge perdue ».
- Vérifications automatiques en fin de sprint (axe-core, vérification mobile) : 0 défaut, à porter en CI.

**⬇️ Moins de**
- Conflits sur les fichiers partagés (1 conflit de fusion sur 8, contre 3 sur 10) : viser zéro.
- Règles écrites deux fois (report actif en SQL et en domaine, santé du jour en deux requêtes, motif de date « Europe/Paris » recopié une quinzaine de fois).
- Écrans qui répondent 403 là où les nouveaux répondent 404 : incohérence à résorber.

## Thèmes identifiés

Les votes sont à compléter par le PO ; le tableau ordonne les thèmes selon les faits du sprint.

1. **Décisions du PO en attente** : « Marge perdue », confrontation par profil, onglets, 404 : une story partielle et quatre sujets reportés.
2. **Fidélité aux maquettes** : la porte fonctionne (fusion refusée), mais un écart de contenu (confrontation) n'a été trouvé qu'à l'audit.
3. **Stabilité de l'environnement de dev** : plantages 139 sans cause, script de suivi perdu.
4. **Règles dupliquées** : parité SQL / domaine, motif de date.

## Discussion

**Décisions en attente.** Pourquoi une story partielle ? Le calcul de la « Marge perdue » change un chiffre déjà affiché ; la question était ouverte à la planification. Cause racine : les questions ouvertes de la planification portaient sur les écrans, pas sur les chiffres déjà publiés.

**Maquettes.** Pourquoi la confrontation par profil manque-t-elle ? La lane F a noté l'écart (reste à faire saisi par lot) mais la fiche US-061 ne le listait pas. Cause racine : la porte vérifie la comparaison visuelle des écrans livrés, pas la couverture de tous les écrans de la maquette.

**Environnement.** Les arrêts 139 n'ont laissé aucun journal exploitable : le conteneur avait déjà redémarré. Cause racine : pas de relevé automatique à l'arrêt.

## Actions du sprint 9

| # | Action | Responsable | Échéance | Critère mesurable (DoD) | Priorité |
|---|--------|-------------|----------|-------------------------|----------|
| 1 | Trancher les quatre décisions en attente (Marge perdue, confrontation par profil, onglets de la fiche projet, 404 sur les autres écrans projet) et les consigner dans `sprint-goal.md` | PO | Planification du sprint 9, avant l'engagement des stories | 4 décisions datées dans `sprint-goal.md` ; 0 story engagée avec une question de calcul ouverte | Haute |
| 2 | Ajouter à la fiche de chaque story d'écran un tableau « maquette → livré / écart admis », rempli avant le passage en revue | orchestrateur | Sprint 9, dès la première story d'écran | 100 % des stories d'écran avec le tableau ; 0 écart de maquette relevé par l'audit UX sans être listé dans la fiche | Moyenne |
| 3 | Relever `docker inspect` (`ExitCode`, `OOMKilled`) et `docker events` à chaque arrêt du conteneur `web` de dev, tester `ZEND_DONT_UNLOAD_MODULES=1` au prochain arrêt | orchestrateur | Sprint 9, avant la pré-clôture de mi-sprint | cause des arrêts 139 consignée, ou 3 arrêts relevés sans cause écrits dans le rapport de mise à jour | Moyenne |

## Suivi des actions du sprint 7

| # | Action | Résultat |
|---|--------|----------|
| 1 | Comparaison à la maquette en porte de fin de lane (TASK-378) | ⚠️ Partiel : la garde de `fusionner-lane.sh` a refusé une fusion (lane A), 0 lane de correction d'alignement d'écran (contre F et G au sprint 7). Mais un écran de la maquette (confrontation par profil, US-061) n'a été vu qu'à l'audit, et les maquettes sombres des dashboards n'ont pas pu être comparées. La lane G corrige des audits, pas des alignements. |
| 2 | Worktrees depuis la tête de la branche, fusion refusée sur base ancienne (TASK-377) | ✅ Outillage livré (`creer-worktree-lane.sh`, `fusionner-lane.sh`) ; 1 conflit de fusion sur 8 (lane B), contre 3 sur 10 au sprint 7. Cible « ≤ 1 conflit sur `services.yaml` et `openapi.json` » tenue : le conflit de la lane B portait sur `ProjetVoter.php`, `DroitProjets.php` et `ProjetVoterTest.php` (droits ajoutés en parallèle par les lanes B et D), résolu en gardant les deux, puis fusionné avec vérification verte. |
| 3 | Rapport d'audit en deux temps (TASK-379) | ✅ Tenue : 4 audits sur 4 (sécurité, technique, UX, mises à jour et optimisations) avec un rapport complet, périmètre lu et « Non vérifié » renseignés. |
| — | Sprint 2, action 2 : décision finance D5 | ❌ Aucune décision consignée au sprint 8 ; à confirmer par le PO. |
| — | Revue des actions du sprint 7 (TASK-383) | ✅ Faite ; le présent tableau en est le résultat. |

## Check-out

ROTI : 5/5 (PO, 02/01/2027).

Verbatims :
- {à remplir par le PO}

## Dette à suivre

- Décisions du PO : « Marge perdue », confrontation par profil, onglets de la fiche projet, 404 sur les autres écrans projet.
- Constats non traités : UX (carte « Actions échues », libellés, légende du nuage, `role="alert"`, onglets des alertes à 375 px) ; techniques (contrôle horaire dépendant du redémarrage, motif de date dupliqué, `catch \Throwable` du contrôle, journal à chaque lecture de l'accueil, parité du dashboard Projets) ; performance du dashboard Projets sans filtre (23 → 43 ms).
- Écarts admis des fiches US-051 à US-062 ; statuts de la marge en constantes (D5).
- Optimisations : PHPUnit en deux jobs, axe-core en CI, nettoyage Docker local, image Alpine de production ; PostgreSQL 18 à décider à part.
- Reportées : US-043 (essai Float), US-059 (Marge perdue), démonstration TASK-479, vérification du worker `scheduler_default` sur demo.
