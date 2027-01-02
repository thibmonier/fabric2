# Rétrospective — Sprint 9 « Sources et fiche projet »

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2027-01-02 |
| Format | Starfish |
| Facilitateur | orchestrateur (Claude) |
| Participants | 1 PO + lanes d'agents (T, A, B, C, D, E et lanes de correction H à O) |

> « Peu importe ce que nous découvrons, nous comprenons et croyons sincèrement que chacun a fait du mieux qu'il pouvait, compte tenu de ce qu'il savait à ce moment-là, de ses compétences et capacités, des ressources disponibles, et de la situation. » — Norman Kerth

## Faits du sprint

- 35 points livrés (en revue) sur 35 engagés, capacité 40 ; 9 stories sur 9 ; US-043 close (volet Float remplacé par l'import CSV, TASK-344 annulée) ; US-071 (Everwin) reportée, en attente d'un exemple d'export du PO.
- 163 commits, PR #33 (CI : en attente). Vérification locale : 2 954 tests, 0 échec, couverture lignes 95,53 %, 406 scénarios Behat verts, 0 défaut mobile.
- Pré-clôture : trois audits (sécurité, technique, UX), aucun constat critique ou haut restant ; le défaut de restitution des vrais noms (codes COL1, PROJET, CLIENT visibles et publiés dans la note) figurait en « Critique ou haute » dans les rapports technique et UX, corrigé dans le sprint avec la consigne anti-injection, le masquage e-mails / URL / téléphones, les bornes de longueur, les cibles de 44 px, le graphique à 375 px et le jeu fictif des écarts.
- Démonstration (TASK-555) pas encore faite ; états « proposition » et « validée » de la préparation du point jamais rendus à l'écran (IA coupée en dev).

## Observations

**🟢 Continuer**
- Décisions du PO datées dans `sprint-goal.md` avant l'engagement (marge perdue, confrontation, onglets, 404, Float CSV) : aucune story partielle, contre une au sprint 8.
- Garde `RoutesProjetHorsPerimetreTest` : elle a détecté une route sans cas de 404, avant le merge.
- Pré-clôture avec trois rapports d'audit écrits : ils ont trouvé la restitution des noms, que les tests n'exerçaient pas.
- Fixtures fictives calquées sur le format Float, aucun export réel versionné.

**🟡 Commencer**
- Fixer l'horloge de test par défaut : elle retombe sur la date réelle quand la variable n'est pas posée, ce qui a cassé un scénario de fraîcheur dès la règle de US-068.
- Passer le rapport de maquette sur la tête finale de la lane, juste avant la fusion : deux fusions refusées (rapport produit sur une tête antérieure, tableau absent).
- Contrôler la mémoire par une mesure propre au test (`memory_reset_peak_usage`) plutôt que par le pic du processus.
- Mesurer la cible de 44 px des états dynamiques (case cochée, élément écarté, erreur), pas seulement l'état initial.

**🔴 Arrêter**
- Publier un texte issu de l'IA sans contrôle de restitution : les codes envoyés à l'IA sont arrivés à l'écran, dans l'API et dans la note publiée.
- Lancer des agents d'audit spécialisés sans plafond de tours adapté : arrêtés à 6 tours sans rapport, relancés en agent généraliste.
- Écrire une consigne de lane avec des ports d'aperçu contradictoires (corrigée en cours de route).

**⬆️ Plus de**
- Tests de bout en bout sur les données sensibles envoyées à une source externe (noms, e-mails, liens, téléphones) : un test de restitution aurait attrapé le défaut avant l'audit.
- Vérification de l'état de la base locale de l'utilisateur au démarrage (migrations appliquées) : l'accueil de `localhost:8443` a donné une erreur SQL, conteneur démarré avant TASK-480.
- Signatures de commits uniformes : 146 commits sur 163 portent une signature « Co-Authored-By », de deux modèles différents (132 et 14) ; 17 n'en portent pas.

**⬇️ Moins de**
- Conflits de fusion sur les fichiers partagés : 3 conflits consignés au journal (lanes A, I, G) plus 1 échec, 4 conflits résolus selon l'orchestrateur (`ResteAFaireApi`, `imports/index`, `projets/voir`…), contre 1 au sprint 8.
- Règles écrites deux fois : « planifié sans temps » entre Integration et Projet, plafond de 8 h/j.
- Fusions refusées pour des causes de forme (options mal placées, renvoi de fiche sans tableau) : les portes fonctionnent, mais on les rencontre trop tard.

## Thèmes identifiés

Les votes sont à compléter par le PO ; le tableau ordonne les thèmes selon les faits du sprint.

1. **Frontière IA** : restitution des noms, anti-injection, masquage des données personnelles ; trouvés à l'audit, pas par les tests.
2. **Tests fragiles** : horloge de test sur la date réelle, mémoire du CSV instable, scénario de fraîcheur cassé par une règle neuve.
3. **Coordination des lanes** : 4 conflits, 2 refus de la porte, consignes contradictoires, signatures différentes.
4. **Dette technique visible** : règles dupliquées, 14 méthodes > 20 lignes, 9 classes > 200 lignes, 29 commentaires `shortcut:`.

## Discussion

**Frontière IA.** Pourquoi les codes COL1, PROJET et CLIENT sont-ils arrivés jusqu'à la note publiée ? Le `Pseudonymiseur` est créé puis jeté : aucune table inverse n'était gardée. Cause racine : la story couvrait l'aller (pseudonymiser) sans critère sur le retour, et l'adaptateur simulé renvoie un texte qui ne contient pas les codes. La synthèse hebdomadaire (US-025) avait le même défaut.

**Tests fragiles.** Le scénario de fraîcheur a cassé quand la règle de US-068 a déplacé « ancienne ». Le test de mémoire lisait le pic du processus, donc dépendait des tests passés avant. L'horloge de test retombe sur la date réelle si la variable n'est pas posée. Cause racine : le temps et la mémoire sont des dépendances implicites, pas injectées par défaut.

**Coordination.** Quatre conflits sur des écrans partagés (`ResteAFaireApi`, `imports/index`, `projets/voir`) : les lanes A, B et C touchent les mêmes gabarits. Deux refus de la porte venaient de rapports produits sur une tête antérieure. La consigne sur les ports de l'aperçu se contredisait ; les agents d'audit spécialisés se sont arrêtés à 6 tours sans rapport. Cause racine : l'ordre de fusion prévoit les fichiers partagés, pas les gabarits partagés.

**Environnement.** La base locale n'avait pas les migrations : le conteneur avait démarré avant TASK-480. Le README le dit désormais ; pas de contrôle à l'ouverture. Côté plantages 139 : outil livré, aucun arrêt observé.

## Actions du sprint 10

| # | Action | Responsable | Échéance | Critère mesurable (DoD) | Priorité |
|---|--------|-------------|----------|-------------------------|----------|
| 1 | Fixer l'horloge de test par défaut (date constante quand la variable n'est pas posée) et faire échouer la suite si un test lit la date réelle | orchestrateur | Sprint 10, avant la première fusion de lane | 0 test dépendant de la date réelle (recherche de `new \DateTime`, `time()` hors `Horloge`) ; suite exécutée à deux dates différentes avec le même résultat | Haute |
| 2 | Mesurer la cible de 44 px des états dynamiques (case cochée, élément écarté, erreur, focus) avec `Tools/verifier-mobile.sh` et l'ajouter à la porte de fin de lane d'écran | orchestrateur | Sprint 10, avant la pré-clôture de mi-sprint | 100 % des écrans livrés avec la mesure des états dynamiques dans le rapport ; 0 cible sous 44 px relevée par l'audit UX | Moyenne |
| 3 | Revue des 29 commentaires `shortcut:` : pour chacun, garder (avec échéance), corriger ou supprimer ; lister les 14 méthodes > 20 lignes et les 9 classes > 200 lignes | PO (arbitrage des `shortcut:` à conserver), orchestrateur (relevé) | Fin du sprint 10 | 29 `shortcut:` classés dans un tableau de la rétro du sprint 10 ; au moins la moitié traités ou planifiés ; 0 nouveau `shortcut:` sans condition d'amélioration | Moyenne |

## Suivi des actions du sprint 8

| # | Action | Résultat |
|---|--------|----------|
| 1 | Trancher les quatre décisions en attente et les consigner dans `sprint-goal.md` | ✅ Tenue : 4 décisions datées du 02/01/2027 ; 0 story engagée avec une question de calcul ouverte ; 0 story partielle. |
| 2 | Tableau « maquette → livré / écart admis » dans chaque fiche d'écran (TASK-481) | ⚠️ Partiel : outil livré, `fusionner-lane.sh` refuse une lane d'écran sans tableau ; il a refusé la lane J (US-061). Mais trois fusions (lanes A, G, J) ont été passées sans rapport de maquette ou sans tableau, avec justification écrite (US-065 sans écran, US-061 renvoyée vers US-063). L'audit UX a relevé dans US-070 une fiche qui disait « Aucune maquette » alors que les maquettes existent, et une mesure à 375 px non faite : corrigé dans le sprint. |
| 3 | Relever les arrêts du conteneur `web` et tester `ZEND_DONT_UNLOAD_MODULES=1` (TASK-482) | ⚠️ Partiel : `Tools/releve-arret-web.sh` et `compose.diagnostic-139.yaml` livrés, mais 0 arrêt relevé sur 3 : le critère « cause consignée ou 3 arrêts relevés » n'est pas atteint. Le lancement reste manuel (décision du PO sur le montage du socket Docker en attente). |
| — | Revue des actions du sprint 8 (TASK-486) | ✅ Faite ; le présent tableau en est le résultat. |
| — | Sprint 2, action 2 : décision finance D5 (statuts de la marge en constantes) | ❓ Non établi : aucune décision consignée dans les sources lues ; le renommage « Marge » de la colonne Finance (décision du 02/01) ne la remplace pas. À confirmer par le PO. |

## Check-out

ROTI : 5/5 (PO).

Verbatims :
- Aucun verbatim donné par le PO.

## Dette à suivre

- Audits : règle « planifié sans temps » dupliquée entre Integration et Projet ; 14 méthodes > 20 lignes ; 9 classes > 200 lignes ; 29 commentaires `shortcut:` ; plafond de 8 h/j dupliqué ; rate limiting des nouvelles écritures ; fichier CSV analysé environ quatre fois ; lecture admin à documenter dans la matrice des droits.
- Mises à jour : php-cs-fixer 3.95 → 3.96 ; retrait de `apt-get upgrade` du Dockerfile.
- Plantages 139 : 0 arrêt relevé sur 3 ; lancement manuel du relevé.
- Reportées : US-071 (Everwin, en attente de l'exemple d'export), démonstration TASK-555 après le merge, vérification de `scheduler_default` sur demo, rendu des états « proposition » et « validée » de la préparation du point.
- CI de la PR #33 : verte, PR mergée le 02/01/2027.
