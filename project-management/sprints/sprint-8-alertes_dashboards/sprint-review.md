# Revue — Sprint 8 « Alertes et dashboards »

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2027-01-02 (démonstration sur demo après le merge) |
| Période du sprint | 2027-01-04 → 2027-01-15 (prévue) ; travail des lanes réalisé les 01/01 et 02/01/2027 |
| Animateur | orchestrateur (Claude) |
| PR | #30, branche `feature/sprint-8-alertes_dashboards` (177 commits depuis `origin/main`) |
| Lanes | T (outillage), B et D (backend), A, C, E, F (écrans), G (corrections d'audit) |

## Objectif

> « Le chef de projet accuse réception d'une alerte ou la reporte, l'accueil reste utile quand rien n'est en alerte et l'administrateur est prévenu si le contrôle des alertes s'arrête ; le directeur dispose du dashboard Projets, de filtres sur les trois dashboards et d'un accueil dont chaque chiffre est celui de son dashboard ; la fiche projet suit trois risques majeurs, confronte staffing et reste à faire et détaille les temps ; les écarts de la démonstration du sprint 7 et les constats mineurs des audits sont corrigés »

**Atteint : ⚠️ partiellement.** Les alertes (accuser, reporter, surveillance), l'accueil sans alerte, le dashboard Projets, les filtres, les risques, le détail des temps et les corrections d'écarts sont en revue. Manque : l'accueil du directeur dont *chaque* chiffre est celui de son dashboard (la « Marge perdue » diffère encore, décision du PO attendue) et la confrontation du staffing par profil sur la fiche projet (écart relevé à l'audit UX, voir plus bas).

## Stories livrées

| ID | Titre | Points | Démo | Statut |
|----|-------|--------|------|--------|
| US-051 | Corriger les écarts de la démonstration du sprint 7 | 3 | ⏳ demo | ✅ en revue |
| US-052 | Sonde : distinguer un refus de facturation | 1 | ⏳ demo | ✅ en revue |
| US-053 | Constats mineurs des audits du sprint 7 | 2 | ⏳ demo | ✅ en revue |
| US-054 | Accuser réception d'une alerte ou la reporter | 3 | ⏳ demo | ✅ en revue |
| US-055 | Accueil utile quand rien n'est en alerte | 2 | ⏳ demo | ✅ en revue |
| US-056 | Surveiller le mécanisme d'alerte | 2 | ⏳ demo | ✅ en revue |
| US-057 | Dashboard Projets | 5 | ⏳ demo | ✅ en revue |
| US-058 | Filtres sur chaque dashboard | 3 | ⏳ demo | ✅ en revue |
| US-060 | Suivre au plus trois risques majeurs | 5 | ⏳ demo | ✅ en revue |
| US-061 | Confronter staffing prévu et reste à faire | 3 | ⏳ demo | ✅ en revue |
| US-062 | Détail des temps par personne, profil, lot, semaine | 3 | ⏳ demo | ✅ en revue |
| US-059 | Accueil du directeur construit à partir des dashboards | 2 | — | 🔄 partielle |
| US-043 | Float et IA à la réalité de demo (reportée du sprint 7) | 3 | — | 🚫 bloquée (Float) |

**Livré (en revue) : 32/37 points (86 %)**, 11 stories sur 13. Sur les 34 points nouveaux : 32 (94 %). Le passage à « done » attend la validation du PO.

## User stories non terminées

| ID | Titre | Points | Avancement | Raison |
|----|-------|--------|------------|--------|
| US-059 | Accueil du directeur construit à partir des dashboards | 2 | partielle | la facturation en retard de l'accueil lit désormais la même lecture que Finance ; reste la « Marge perdue » : l'accueil ne compte que les projets critiques, Finance tous les projets sous leur marge vendue. L'aligner change le chiffre de l'accueil : décision du PO attendue |
| US-043 | Float et IA à la réalité de demo | 3 | Anthropic vérifié joignable sur demo ; Float non essayé | aucun jeton Float valide ; `FLOAT_ACTIF` reste désactivé |

## Contenu livré

- **Reliquats** : US-051 (écarts de la démonstration du sprint 7 ; le 1er du mois affiche le dernier mois qui a des temps) ; US-052 (état « refusé : facturation » de la sonde, sans reprendre le message du SDK) ; US-053 (constats mineurs des audits du sprint 7, en-tête replié à 375 px).
- **Alertes et accueil** : US-054 (accuser réception, reporter jusqu'à 30 jours, lever le report, mention « Aggravée depuis le report ») ; US-055 (cinq prochaines échéances sur 30 jours quand rien n'est en alerte) ; US-056 (contrôle horaire par le Scheduler, `GET /api/v1/alertes/controle`, bandeau sur l'accueil de l'administrateur au-delà de 24 h).
- **Dashboards** : US-057 (dashboard Projets, section « Dashboards » du menu pour le directeur et l'administrateur, nuage de la marge à terminaison) ; US-058 (filtres dans l'adresse sur les trois dashboards, sans mémorisation) ; US-059 en partie (facturation en retard alignée sur Finance, test de cohérence accueil / dashboards).
- **Fiche projet** : US-060 (trois risques ouverts au plus, gravité, action, responsable, échéance) ; US-061 (écart staffing contre reste à faire, date de fin résultante ou « Non couvert ») ; US-062 (détail des temps par personne, profil, lot, semaine ; temps non saisis signalés).
- **Outillage de la lane T** : `Tools/fusionner-lane.sh` avec garde de comparaison aux maquettes, `Tools/creer-worktree-lane.sh`, modèle de rapport d'audit en deux temps (`var/audits/`).
- **Lane G** : corrections des audits (404 hors périmètre sur alertes, risques et temps ; accueil du chef de projet sans compteurs globaux ; parité SQL / domaine du report ; `Horloge::aujourdhui()` ; nuage de marge lisible ; filtres inconnus sans 404 ; santé calculée sans fait du jour journalisée).

## Métriques

| Métrique | Valeur | Tendance |
|----------|--------|----------|
| Points engagés | 37 (capacité 40) | ↗️ vs 26 (S7) |
| Points livrés (en revue) | 32 | ↗️ vs 23 ; historique S2 à S7 : 29, 56, 41, 28, 30, 23 |
| Taux de complétion | 86 % | ↘️ vs 88 % (S7) |
| Commits depuis `origin/main` | 177 | — |
| Fusions de lanes journalisées (`var/fusions.log`) | 8 : 6 vertes, 1 conflit de fusion (lane B), 1 refusée par la garde (lane A) | ↗️ vs 4 vertes sur 10 (S7) |
| Audit de sécurité | 0 critique ou haute ; 2 moyennes corrigées (404 hors périmètre, `dernierControle` servi au chef de projet) | ↗️ |
| Audit technique | 0 critique ou haute ; 4 moyennes (parité SQL / domaine du report corrigée, `Horloge::aujourdhui()` corrigée ; autres voir limites) | = |
| Audit UX | 0 critique ou haute ; 4 moyennes (nuage, filtres 404 corrigés ; confrontation par profil, libellé « Actions échues » voir plus bas) | = |
| `composer audit`, `importmap:audit` | aucune alerte ; hadolint 2.20.0 | = |

Vérification locale complète : **2 500 tests**, **347 scénarios Behat**, **couverture 94,92 %** ; axe-core : 0 violation (100 passes) ; vérification mobile 375 px : 0 défaut (112 captures, clair et sombre). Sprint 7 : 2 069 tests, 96,47 %, 266 scénarios. La couverture baisse de 1,5 point tout en restant au-dessus du seuil de 80 %. Le graphique de burndown n'est pas reproduit : les stories passent en revue en bloc par les fusions de lanes.

## Démonstration

Faite le 02/01/2027 sur demo, après le merge de la PR #30 (`44283eb`, déploiement SUCCESS, `/sante` 200) et le rechargement du jeu fictif (12 projets, 13 alertes, 4 risques). Aucune erreur dans la console.

- **Camille (chef de projet)** : l'accueil annonce « 6 alertes sur vos 3 projets », avec les mentions « Aggravée depuis le report », « Accusée par moi le 02/01 » et « Non accusée ». « Accuser réception » sur une alerte de Migration vers le cloud affiche la confirmation et l'alerte reste comptée. « À faire cette semaine » montre l'action échue. La fiche d'Application mobile montre la carte « Risques majeurs » (aucun risque ouvert sur ce projet) et « Voir le détail des temps » ouvre le sous-écran Temps (51,5 j sur 8 semaines, par personne, profil ou lot).
- **Dominique (directeur)** : section « Dashboards » du menu (Dashboard projets, Staffing et ressources, Finance). Le dashboard Projets affiche les tuiles, la dérive par projet, le nuage avec sa légende et le tableau des 12 projets. Une valeur de filtre inconnue (`?sante=inconnue`) affiche la page avec « Filtre ignoré » et « Réinitialiser les filtres », sans 404.
- **Contrôle horaire des alertes** : le consommateur `scheduler_default` tourne dans le conteneur web (`docker/demarrer-demo.sh`) ; aucun contrôle n'était encore enregistré 15 minutes après le déploiement, le premier étant attendu une heure après le démarrage. À revérifier.

Écarts relevés pendant la démonstration, pour le sprint 9 :
1. Le message « Filtre ignoré » cite les codes techniques (`a_surveiller`, `sous_controle`) au lieu des libellés.
2. Le nuage ne place que 8 projets sur 12, sans dire pourquoi les 4 autres manquent.
3. La colonne « Marge finale » du tableau passe sur trois lignes (« vendue 34,1 % »).
4. Sur l'écran Temps, le choix « Par lot » est seul sur une deuxième ligne (constat bas 11 de l'audit UX, non résolu sur demo).
5. L'action échue de « À faire cette semaine » ouvre la fiche projet, où la carte des risques dit « Aucun risque majeur ouvert » : l'action vient d'une note, ce que l'écran ne dit pas.

## Écarts admis (consignés dans les fiches)

- **US-054** : pas d'« Historique du traitement », de colonne « Reportée par », de motif ni d'« Annuler l'accusé » (le modèle ne conserve ni événements ni auteur du report, ADR-013) ; confirmation par message éclair.
- **US-055 et US-056** : pas de pastille « Contrôle à jour », de tuile « Contrôle des alertes » ni de lien « Voir l'état du contrôle ».
- **US-057 et US-058** : pas d'export CSV ni de filtre « Site » (hors sprint) ; types « Forfait » et « Régie » seulement ; titre d'analyse neutre ; résumé « 1 projet » sans total non filtré ; section « Dashboards » du menu (décision du PO).
- **US-059** : « Marge perdue » non alignée (décision attendue).
- **US-062** : « temps non validés » non modélisé par la source.
- **US-043** : contrat de l'API Float inchangé (ADR-010), non confronté au réel.

## Points de vigilance et limites

- **Limites connues** : dashboard Projets sans filtre : 23 → 43 ms (la sous-requête de coût agrège toute la table `temps` ; filtré : 2,5 ms) ; les autres écrans projet (fiche, reste à faire, notes, échéancier, staffing, arbitrage) répondent encore 403 hors périmètre, alors que les écrans neufs répondent 404.
- **Plantages FrankenPHP (code 139)** en dev, sans cause trouvée : le conteneur était sain à l'audit, aucun journal d'arrêt ; piste publique php/frankenphp #2986 (ICU, `intl`), non démontrée applicable. Le script de suivi du dossier de travail a disparu en cours de sprint.
- **Audit UX non traité** : confrontation par profil de la maquette `staffing-projet-confrontation` non livrée (quatre tuiles globales) et écart non listé d'abord dans la fiche US-061 ; carte « Actions échues : Non alimenté » du point hebdomadaire ; onglets de la maquette remplacés par des boutons ; constats bas (libellés, légende du nuage, `role="alert"` statique, onglets des alertes à 375 px).
- **Audit technique non traité** : contrôle horaire dépendant du redémarrage du worker (`--time-limit=3600`, pas de `from`) ; motif de date « Europe/Paris » recopié une quinzaine de fois ; pas de test de parité pour le dashboard Projets, les risques et le détail des temps.
- **Non vérifié** : CSRF des Live Components et états accusée / reportée en fonctionnel ; bandeau « contrôle en retard » et « actions échues » (absents des fixtures) ; maquettes sombres des dashboards (noms absents) ; suite de tests des audits (lancée seulement à la vérification locale).
- **Optimisations proposées** : PHPUnit en deux jobs (CI 3 min 49 à 7 min), axe-core en CI, nettoyage Docker local (~60 Go), image Alpine de production à tester ; PostgreSQL 18 reste une décision d'architecture.

## Feedback des parties prenantes

À recueillir auprès du PO à la démonstration.

### Positif
- {à remplir}

### À améliorer
- {à remplir}

### Nouvelles idées
- {à remplir}

### Questions à poser au PO
1. **Marge perdue** : l'accueil compte-t-il tous les projets sous leur marge vendue (comme Finance, le chiffre change) ou les seuls critiques (l'accueil reste différent de son dashboard) ?
2. **Confrontation du staffing par profil** (reste à faire saisi par lot) : à livrer au sprint 9 ?
3. **Onglets de la fiche projet** de la maquette, ou boutons et menu contextuel conservés ?
4. **404 sur les autres écrans projet** : aligner fiche, reste à faire, notes, échéancier, staffing, arbitrage sur les écrans neufs ?
5. Quand le jeton Float sera-t-il posé pour essayer Float (US-043) ?

## Décisions du PO après la revue (02/01/2027)

1. **Marge perdue (US-059)** : une seule règle de calcul de la marge perdue d'un projet, partagée par l'accueil et Finance. L'accueil du directeur garde le cumul des projets critiques, avec un lien vers la liste de tous les projets ; Finance montre la liste des projets sous leur marge vendue. Les deux chiffres portent le libellé de leur périmètre.
2. **Staffing du projet (US-061)** : faire la confrontation par profil de la maquette (graphique, tableau, encadré « Comment lire »), ce qui suppose un reste à faire ventilé par profil.
3. **Fiche projet** : passer aux onglets de la maquette (Synthèse, Staffing, Temps, Point hebdomadaire, Échéancier).
4. **Hors périmètre** : la fiche projet, le reste à faire, les notes, l'échéancier, le staffing et l'arbitrage répondent 404, comme les alertes, les risques et les temps.

## Impact sur le backlog

| Action | US | Description |
|--------|-----|-------------|
| Terminer | US-059 | « Marge perdue » selon la décision du PO |
| Terminer | US-043 | Essai réel Float dès qu'un jeton valide existe ; consigner l'essai Anthropic réussi |
| À créer (proposition) | — | Confrontation du staffing par profil (maquette `staffing-projet-confrontation`) |
| À créer (proposition) | — | 404 hors périmètre sur les autres écrans projet ; onglets de la fiche projet |
| À créer (proposition) | — | Constats UX et techniques non traités ; CI plus rapide, axe-core en CI |

À confirmer par le PO à la revue.

## Prochaines étapes

1. Merge de la PR #30 après validation du PO.
2. Vérifier le worker `scheduler_default` sur demo, recharger le jeu fictif, puis démonstration (TASK-479).
3. `/bear-workflow:retro 8 --close` après la rétrospective ; revue des actions.
