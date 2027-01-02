# Revue — Sprint 9 « Sources et fiche projet »

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2027-01-02 (démonstration faite sur demo après le merge) |
| Période du sprint | 2027-01-04 → 2027-01-15 (prévue) ; travail des lanes réalisé le 02/01/2027 (commits de 10 h 42 à 15 h 47) |
| Animateur | orchestrateur (Claude) |
| PR | #33, branche `feature/sprint-9-sources_fiche_projet` (163 commits depuis `main`, 488 fichiers, +16 664 / −994 lignes) ; CI : verte (GitGuardian, image Docker, qualité et tests), mergée le 02/01/2027 (`321ff47`) |
| Lanes | Sans écran : T (outillage), A (404 hors périmètre, US-065), B (reste à faire par profil, US-063), C (import CSV Float, US-067), D (marge perdue, US-059), E (préparation du point, US-070). Écrans : H (marge perdue puis écarts entre sources, US-059 et US-069), I (carte Float puis sources indisponibles, US-067 et US-068), F (onglets, US-064), J (confrontation par profil, US-063), K (préparation du point, US-070), L (écarts de la démo du sprint 8, US-066). Décisions du PO : G (lecture par l'administrateur, US-065), M (ordre du jour enregistré, US-070). Pré-clôture : N (IA et sécurité), O (écrans et maquettes) |

## Objectif

> « Le directeur lit une marge perdue unique, partagée par l'accueil et Finance ; le chef de projet navigue dans la fiche projet par onglets, confronte son staffing et son reste à faire profil par profil et ne voit plus les projets des autres (404) ; l'administrateur importe l'export CSV « people » de Float à la place de l'API, garde la dernière valeur connue quand une source manque et voit les écarts entre sources ; le directeur prépare son point CP / DP avec une IA simulée par défaut ; les écarts de la démonstration du sprint 8 sont corrigés »

**Atteint : ✅ en revue, avec deux réserves.** Les neuf stories engagées sont en revue et chaque élément de l'objectif est livré. Réserves : (1) la préparation du point affiche encore « [nombre] » à la place des nombres masqués ; (2) la démonstration sur demo (TASK-555) relève 7 écarts mineurs, listés plus bas. Le passage à « done » attend la validation du PO.

## Stories livrées

| ID | Titre | Points | Démo | Statut |
|----|-------|--------|------|--------|
| US-065 | 404 hors périmètre sur tous les écrans et API du projet (+ lecture admin) | 2 | ⏳ demo | ✅ en revue |
| US-059 | Marge perdue unique : accueil (critiques + lien) et Finance (liste sous marge vendue) | 2 | ⏳ demo | ✅ en revue |
| US-064 | Onglets de la fiche projet | 5 | ⏳ demo | ✅ en revue |
| US-063 | Confrontation staffing / reste à faire par profil (+ saisie par lot et profil) | 8 | ⏳ demo | ✅ en revue |
| US-067 | Import de l'export CSV « people » de Float | 5 | ⏳ demo | ✅ en revue |
| US-066 | Écarts de la démonstration du sprint 8 | 2 | ⏳ demo | ✅ en revue |
| US-068 | Dernière valeur connue si une source est indisponible | 3 | ⏳ demo | ✅ en revue |
| US-069 | Écarts entre sources | 3 | ⏳ demo | ✅ en revue |
| US-070 | Préparation du point CP / DP par l'IA | 5 | ⏳ demo (états IA non rendus) | ✅ en revue |
| US-043 | Float et IA à la réalité de demo (reportée du sprint 7) | 3 (hors engagement) | — | ✅ close côté Float : remplacée par l'import CSV (US-067), TASK-344 annulée ; essai Anthropic consigné |
| US-071 | Adaptateur Everwin CSV | 3 (hors engagement) | — | ⏸️ reportée |

**Livré (en revue) : 35/35 points engagés (100 %)**, 9 stories sur 9. Hors engagement : US-071 non démarrée. Le passage à « done » attend la validation du PO.

## User stories non terminées

| ID | Titre | Points | Avancement | Raison |
|----|-------|--------|------------|--------|
| US-071 | Adaptateur Everwin CSV | 3 | non démarrée | en attente d'un exemple d'export du PO (temps passés par personne et par projet) ; hors engagement, sans effet sur l'objectif |

## Contenu livré

- **Fiche projet** : US-064 (onglets Synthèse, Staffing, Temps, Point hebdomadaire, Échéancier, une page par onglet, navigation au clavier, défilement horizontal à 375 px) ; US-063 (saisie du reste à faire par lot et profil, « Non ventilé » jamais réparti, confrontation par profil : trois tuiles, encadré « Comment lire la date de fin », graphique et tableau) ; US-065 (404 hors périmètre en lecture comme en écriture, 403 pour qui voit le projet sans droit, lecture de la fiche pour l'administrateur, écritures et IA refusées).
- **Accueil et Finance** : US-059 (règle unique `MargePerduProjet` ; accueil : tableau « Projets critiques » et tuile « Masquée » quand les coûts sont masqués ; Finance : liste des projets sous leur marge vendue, tuile « Dont projets critiques », colonne « Marge » à la place de « Statut »).
- **Sources** : US-067 (import du CSV Float sans jeton, un dépôt lance les deux imports, rejeu sans doublon, purge du fichier brut à 7 jours, ADR-015) ; US-068 (règle « source disponible » à 48 h ouvrées, bandeau « dernière valeur connue », `GET /api/v1/sources/fraicheur` enrichi) ; US-069 (écran `/imports/ecarts` et `GET /api/v1/integration/ecarts`, tolérance 0,5 j sur 8 semaines).
- **IA** : US-070 (préparation du point CP / DP : dix éléments au plus, tous sourcés, proposition non validée, validation enregistrée comme note « Ordre du jour du point CP / DP » sans doublon ; simulée par défaut, aucun appel réel en test).
- **Écarts du sprint 8** : US-066 (« Filtre ignoré » en libellés, nuage « 8 projets sur 12 » avec la liste des absents, « Marge finale » sur une ligne, « Par lot » sur la même rangée, action échue qui ouvre sa note).
- **Outillage** : TASK-480 (migrations locales automatiques au démarrage du web de dev), TASK-481 (tableau « maquette → livré » exigé par `fusionner-lane.sh`), TASK-482 (`Tools/releve-arret-web.sh`, `compose.diagnostic-139.yaml`).
- **Corrections de pré-clôture** : restitution des vrais noms dans la préparation du point et la synthèse hebdomadaire (US-025) ; consigne anti-injection (sources délimitées, chevrons neutralisés) ; masquage des e-mails, liens et téléphones avant envoi à l'IA ; bornes de longueur des messages d'import ; cibles de 44 px ; étiquettes du graphique à 375 px ; libellés ; jeu fictif des écarts (287 affectations alignées, 8 écarts volontaires) ; note du README sur le redémarrage local.

## Métriques

| Métrique | Valeur | Tendance |
|----------|--------|----------|
| Points engagés | 35 (capacité 40) | ↘️ vs 37 (S8) |
| Points livrés (en revue) | 35 | ↗️ vs 32 ; historique S2 à S8 : 29, 56, 41, 28, 30, 23, 32 |
| Taux de complétion | 100 % | ↗️ vs 86 % (S8) |
| Commits depuis `main` | 163 | ↘️ vs 177 (S8) |
| Fusions de lanes journalisées (`var/fusions.log`, sprint 9) | 16 lanes ; 12 fusions « vérification verte » (la lane J après deux refus de la porte) ; 3 conflits de fusion consignés (lanes A, I, G) et 1 échec code 1 (lane M, fusion conservée), sans ligne « verte » au journal (vérification reprise après correction : test mémoire instable pour M, route sans cas pour A, règle 403/404 pour G, scénario de fraîcheur pour I) ; refus de la porte : lane A (rapport de maquette introuvable), lane J (rapport produit sur une tête antérieure, tableau « maquette → livré » absent) | ↘️ vs 6 vertes sur 8 (S8) ; 3 conflits résolus (`ResteAFaireApi`, `imports/index.html.twig`, `projets/voir.html.twig`) |
| Audits de pré-clôture | sécurité : 0 critique ou haute ; technique et UX : 1 défaut rangé en « Critique ou haute » (noms restitués), corrigé dans le sprint ; aucun constat critique ou haut restant | = |
| `composer audit` | aucune vulnérabilité ; un seul paquet à jour possible (php-cs-fixer 3.95 → 3.96) | = |

Vérification locale finale : **2 954 tests, 0 échec**, **couverture lignes 95,53 %**, **406 scénarios Behat verts**, **0 défaut mobile** (375 px). Sprint 8 : 2 500 tests, 347 scénarios, 94,92 %. **CI : verte** (PR #33). Le graphique de burndown n'est pas reproduit : les stories passent en revue en bloc par les fusions de lanes. Tâches : 76 sur 80 dans les stories (les 4 restantes sont celles de US-071, reportée) ; tâches transverses : 6 sur 8 (restent TASK-486, revue des actions de la rétro du sprint 8, et TASK-555, faite après le merge).

## Démonstration

**Faite le 02/01/2027 sur demo** (TASK-555), après le merge de la PR #33 (`321ff47`, déploiement Railway en SUCCESS, `/sante` 200, aucune migration en attente) et le rechargement du jeu fictif (12 projets, 13 alertes, 587 affectations, 4 risques).

- **Directeur (Dominique)** :
  - accueil : tuile « Marge perdue −30,4 k€ » (projets critiques) et tableau « Projets critiques » (3 projets, total −30,4 k€), lien vers les projets sous marge vendue ;
  - Finance : tuiles « Marge perdue 33,1 k€ », « 4 sur 8 » et « Dont projets critiques 30,4 k€ » (même montant que l'accueil), liste des projets sous leur marge vendue avec la colonne « Marge » (« Très sous la marge vendue », « Sous la marge vendue ») ;
  - fiche projet par onglets (Synthèse, Staffing, Temps, Échéancier) ; onglet Staffing : graphique et confrontation par profil, reste à faire « Non ventilé » à part ;
  - préparation du point CP / DP sur « Application mobile » : **un appel réel à l'IA**, 4 éléments proposés, chacun avec sa source (note et auteur), vrais noms restitués, aucun code COL1 / PROJET / CLIENT visible ; « Valider la sélection » publie l'ordre du jour dans le fil de notes, avec le lien « Voir la note dans le fil ». Sur « API partenaires » (aucune note ni risque), l'écran dit qu'aucun appel n'est fait.
- **Administrateur** : écran Imports (carte « Float (export CSV) »), écran « Écarts entre sources » (5 « planifié sans temps » lisibles, tolérance 0,5 j), fiche projet ouverte en lecture avec la marge et le facturé « Masqué ».

**Écarts relevés à la démonstration** (pour le sprint 10) :
1. **Bandeau « Aucune donnée importée depuis Float » sur tous les écrans** : le jeu fictif crée les affectations sans import Float enregistré ; la fraîcheur affiche « Float : aucun import » et l'écran des écarts « aucun import appliqué ».
2. **L'administrateur voit le bouton « Saisir le reste à faire »** sur la fiche projet alors qu'il lit sans écrire (l'écriture elle-même est refusée).
3. **Erreur JavaScript au chargement des onglets** (`onglets_controller` : « Cannot read properties of undefined (reading 'find') ») : la navigation au clavier entre onglets n'est sans doute pas active ; les liens fonctionnent.
4. **Préparation du point** : les nombres masqués avant l'envoi restent « [nombre] » dans le texte proposé et dans la note publiée ; dans la vue « Sélection validée », les liens « Source » ne sont pas alignés à droite.
5. **Signe de la marge perdue** : « −30,4 k€ » sur l'accueil, « 33,1 k€ » sans signe sur Finance.
6. **Onglet Staffing** : le sous-titre dit « huit semaines », le graphique « sur 26 semaines ».
7. **Imports** : le texte de la carte Float dit que le fichier est supprimé après l'import, alors qu'un fichier avec anomalies est désormais gardé 7 jours ; l'ancienne carte « Float » (connecteur simulé) reste affichée à côté de la carte CSV.

**Non vérifié** : le premier contrôle horaire des alertes par `scheduler_default` ; le parcours du chef de projet (Camille) n'a pas été rejoué à l'écran sur demo.

## Écarts admis (consignés dans les fiches)

- **US-067** : un seul export Float constaté (12 semaines) ; 8 h = 1 j et « tout ferme » (le CSV ne distingue pas le provisoire), validés par le PO ; colonne Task ignorée ; SCHEDULED et CAPACITY contrôlent sans être importées ; motifs d'absence non importés.
- **US-063** : l'écart à la fin contractuelle quitte la carte (toujours dans l'API) ; l'historique sans profil reste « Non ventilé ».
- **US-064** : reste à faire, notes et arbitrage restent des blocs de l'onglet Synthèse.
- **US-065** : l'administrateur lit sans écrire ; US-061 (sprint 8) ne reçoit qu'un renvoi vers le tableau d'US-063.
- **US-059** : seule la tuile « Marge perdue » était maquettée sur l'accueil ; le tableau « Projets critiques » est livré sur décision du PO.
- **US-070** : la fiche dit désormais que les maquettes `preparation-point*.html` existent ; mesure à 375 px consignée.

## Points de vigilance et limites

- **À planifier (audits)** : règle « planifié sans temps » dupliquée entre Integration et Projet ; 14 méthodes de plus de 20 lignes et 9 classes de plus de 200 lignes ; 29 commentaires `shortcut:` à revoir ; plafond de 8 h/j dupliqué ; rate limiting des nouvelles écritures ; fichier CSV analysé environ quatre fois ; lecture admin à documenter dans la matrice des droits ; php-cs-fixer 3.95 → 3.96 ; retrait de `apt-get upgrade` du Dockerfile.
- **Plantages FrankenPHP (code 139)** : outil de relevé livré, **0 arrêt relevé sur 3 nécessaires**, cause non trouvée (`diagnostic-139.md`) ; le lancement du relevé n'est pas déclenché par `docker compose up` (décision laissée au PO).
- **Base locale** : le conteneur de l'utilisateur a démarré avant TASK-480, sans les migrations : l'accueil de `localhost:8443` a donné une erreur SQL ; la note du README dit de relancer `docker compose up -d web`.
- **Non vérifié par les audits** : rendu de la carte Float CSV (fichier lu, refus, rejeu) ; comparaison visuelle pixel à pixel aux maquettes non rejouée ; comportement clavier des onglets lu en partie ; échappement des gabarits `imports/*` présumé ; versions amont des images, actions et importmap ; migrations du sprint non relues par l'audit de sécurité ; configuration d'hébergement (`upload_max_filesize`, `post_max_size`).
- **Règle de disponibilité** : à 48 h ouvrées, l'état « ancienne » d'une source est rare en semaine ; à observer à l'usage.

## Feedback des parties prenantes

ROTI du PO : 5/5. Décision D5 (données financières visibles par le CP) : le PO croyait l'avoir tranchée ; les questions lui ont été rappelées, réponse attendue.

### Positif
- {à remplir}

### À améliorer
- {à remplir}

### Nouvelles idées
- {à remplir}

### Questions à poser au PO
1. **Everwin (US-071)** : quand l'exemple d'export des temps par personne et par projet sera-t-il fourni ?
2. **Relevé des arrêts 139** : accepter un service compose qui monte `/var/run/docker.sock`, ou garder le lancement manuel du script ?
3. **Purge à 7 jours du CSV brut** : valider la durée une fois le premier import réel passé.
4. **Règle de disponibilité (48 h ouvrées)** : la conserver, ou durcir pour que « ancienne » apparaisse plus souvent en semaine ?

## Décisions du PO pendant le sprint (02/01/2027)

Maquettes du sprint validées (68 artboards) ; l'administrateur ouvre les fiches projet en lecture ; import Float direct au dépôt (pas d'étape « Appliquer ») ; la sélection validée de la préparation du point est enregistrée comme note « Ordre du jour du point CP / DP » ; tableau « Projets critiques » de l'accueil et tuile « Dont projets critiques » de Finance ajoutés ; colonne Finance « Statut » renommée « Marge » ; tuile « Marge perdue » affichée « Masquée » quand les coûts sont masqués ; fichier CSV brut purgé à 7 jours.

## Impact sur le backlog

| Action | US | Description |
|--------|-----|-------------|
| Reporter | US-071 | Adaptateur Everwin, en attente de l'exemple d'export |
| À créer (proposition) | — | Dette technique des audits : règle « planifié sans temps » et plafond de 8 h/j dupliqués ; 14 méthodes et 9 classes au-dessus des limites ; revue des 29 `shortcut:` |
| À créer (proposition) | — | Rate limiting des nouvelles écritures ; fichier CSV analysé une seule fois ; matrice des droits avec la lecture admin |
| À créer (proposition) | — | php-cs-fixer 3.96 ; retrait de `apt-get upgrade` du Dockerfile |

À confirmer par le PO à la revue.

## Prochaines étapes

1. ✅ CI verte et merge de la PR #33 (`321ff47`).
2. ✅ Jeu fictif rechargé sur demo et démonstration (TASK-555) ; `scheduler_default` reste à vérifier.
3. `/bear-workflow:retro 9 --close` après la rétrospective ; revue des actions.
