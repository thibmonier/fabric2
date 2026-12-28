# Cahier des charges — Pilotage de La Fabrique

23 déc. 2026 · @Thibaut Monier

L’application réunit dans une seule interface les finances, les temps, le staffing et le suivi hebdomadaire des projets de La Fabrique. Un prototype vérifie d’abord que l’outil est réalisable et utile. Si les signaux sont positifs, le premier lot équipe le binôme chef de projet / directeur de projet ; l’entité, le staffing, la finance et la RH suivent.

## Étape en cours : le prototype

Le prototype sert à décider si l’outil réel mérite d’être lancé. Il répond à huit questions, sur quatre écrans, avec des données fictives. Les sections 1 à 18 décrivent la cible ; seules les exigences citées ici concernent le prototype.

### Ce qu’il doit prouver

| Réf. | Question | Test | Signal positif |
| --- | --- | --- | --- |
| PT-01 | Everwin fournit-il de quoi calculer dérive et marge ? | Examiner un export sur 3 projets de types différents | Consommé retrouvé à l’identique ; données manquantes listées et saisissables |
| PT-02 | Peut-on relier un projet et une personne d’un outil à l’autre ? | Rapprocher les mêmes 3 projets entre Everwin, Float et GitLab | Au moins 90 % des lignes reliées, le reste corrigé à la main |
| PT-03 | Float se lit-il sans risque d’écriture ? | Connecteur en lecture sur un échantillon | Toute tentative d’écriture est bloquée et testée |
| PT-04 | Le point hebdomadaire est-il assez rapide ? | 2 chefs de projet le remplissent deux fois | Moins de 10 minutes au second essai |
| PT-05 | L’accueil fait-il ressortir les bons sujets ? | Le directeur désigne les projets à traiter parmi 12 projets fictifs | Les 3 projets en difficulté trouvés en moins d’une minute |
| PT-06 | La pile technique tient-elle ensemble ? | Déployer PHP 8.6, Symfony 8.2, FrankenPHP et API Platform sur Railway | Les quatre écrans passent par l’API, sans extension bloquante |
| PT-07 | L’IA fait-elle gagner du temps ? | Synthèse du point hebdomadaire (IA-01) sur 10 cas fictifs | Au moins 7 synthèses gardées avec des retouches mineures |
| PT-08 | Quel effort demande l’outil réel ? | Relever le temps passé et le coût par récit | Lot 1 estimé à partir de mesures |

Ces seuils sont des propositions, à valider avant de commencer.

### Périmètre

| Inclus | Exigences | Exclu du prototype |
| --- | --- | --- |
| Accueil du chef de projet et du directeur | ACC-01, ACC-03, ACC-04, ACC-09 à ACC-12 | Accueil finance et administrateur, e-mails |
| Fiche projet | PRJ-02, PRJ-04, PRJ-05, PRJ-08 | Avenants, données techniques GitLab à l’écran |
| Point hebdomadaire et notes | PRJ-11, PRJ-12, PRJ-13, PRJ-16, PRJ-17 | Pouls d’équipe |
| Liste des projets | PRJ-01 | Matrice santé et marge, comparaisons |
| Deux profils simulés, avec leurs droits | API-02 | Connexion d’entreprise, délégations |
| Import par fichier | INT-01, INT-04, INT-05 | Imports automatiques, SharePoint, Salesforce |

L’accueil du directeur contient une synthèse du staffing à 4 semaines et des chiffres de la BU. Les dashboards Staffing et Finance sont maquettés maintenant, mais développés après la décision de lancer. Budget et RH ne sont pas prototypés. Ces modules dépendent des réponses à PT-01 et PT-02.

**Première intention graphique** : [Maquettes v0](https://claude.ai/artifact/R24xf4PKSbAeMUfLWfeaLj), en données fictives, validées le 24 décembre 2026 comme base du prototype.

### Données

- **Application en ligne** : 12 projets, 25 personnes facturables et 6 mois d’historique, tous fictifs. Le jeu contient des cas sains, en dérive, incomplets et incohérents.
- **Tests PT-01 à PT-03** : réalisés à part, sur des extraits autorisés, sans envoi vers Railway ni vers un outil d’IA. Seuls les constats sont reportés ici.

### Décision de fin de prototype

| Résultat | Condition | Suite |
| --- | --- | --- |
| Lancer | PT-01, PT-02, PT-04 et PT-05 positifs | Décisions de la section 1 prises, puis lot 1 |
| Ajuster | PT-01 ou PT-02 partiel, usages positifs | Compléter par saisie ou fichier, puis nouveau test |
| Arrêter | PT-04 ou PT-05 négatif après une correction | Garder le reporting actuel et étudier un outil du marché |

PT-03, PT-06 et PT-07 ne bloquent pas la décision : une solution de remplacement existe pour chacun. Si la décision est de lancer, le prototype devient la v0 de l’outil réel.

### Un code conservé pour la v0

Le périmètre est réduit, pas la qualité. Ce qui coûte cher à reprendre est fait correctement dès le premier sprint ; le reste attend la décision.

| Dès le premier sprint | Reporté après la décision |
| --- | --- |
| Découpage en modules et modèle de données du lot 1 | Écrans détaillés de staffing, finance et RH |
| Fonctions exposées par l’API, droits vérifiés côté serveur | Connexion par le compte d’entreprise |
| Tests des règles de calcul et des droits | Tests de charge |
| Format commun des connecteurs, alimenté par fichier | Synchronisations automatiques |
| Design system, thèmes clair et sombre | Écrans des autres profils |
| Intégration continue, image Docker, migrations | Sauvegardes, supervision et hébergement de production |

Pour que cette transmission soit possible, le dépôt ne contient aucun code venant d’un autre projet et aucune donnée réelle de Conserto.

## 1. Décisions à prendre avant de lancer

Ces décisions conditionnent l’outil réel. Deux concernent déjà le prototype : D2, qui fixe son cadre de développement et sa transmission ; D1, avant les tests PT-01 à PT-03. L’application elle-même n’utilise que des données fictives.

| N° | Décision | Position proposée | Qui décide | Statut |
| --- | --- | --- | --- | --- |
| D1 | Mandat du projet et accès aux données internes | Accord écrit avant toute connexion à un outil réel | Direction | Validé |
| D2 | Propriété du code et réutilisation d’un projet antérieur | Application autonome : dépôt, base de données et hébergement séparés. Fonctions, ergonomie et retours d’expérience peuvent inspirer ; aucun code copié sans accord écrit. Le prototype est développé à titre personnel, hors temps de travail et sur un dépôt privé. S’il est concluant, il est présenté à la direction, puis transmis en totalité à Conserto par un accord écrit, sans copie conservée | Direction | Proposé |
| D3 | Hébergement | Railway pour la démonstration en données fictives ; production à valider au titre de l’ISO 27001 | Responsable sécurité | Proposé |
| D4 | Outil de suivi commercial avant l’évaluation d’une affaire | À identifier : SharePoint ne couvre que les affaires déjà détectées | Commerce | À trancher |
| D5 | Données financières visibles par le chef de projet | Jours, facturation et marge du projet ; jamais le coût d’une personne | Direction, finance | Proposé |
| D6 | Durée d’une journée de référence | Une seule règle de conversion entre Float (heures) et Everwin | Finance | À trancher |
| D7 | Données RH importées | Compétences, souhaits, formations, échéances ; ni salaire ni donnée de santé | RH | Proposé |
| D8 | Fournisseur d’IA et données autorisées | Contrat au nom de l’entreprise, traitement dans l’Union européenne, aucune réutilisation des données | Direction, responsable sécurité | À trancher |

## 2. Contexte et objectifs

La Fabrique réalise les projets au forfait et les centres de services de Conserto, avec une trentaine de personnes entre Nantes et Rennes, dont 25 facturables. Ses données de pilotage sont réparties dans cinq outils. Aucun ne donne à lui seul la marge d’un projet, la charge à venir et l’état de la facturation.

**Objectifs**

| Objectif | Mesure de réussite | Cible proposée, à valider |
| --- | --- | --- |
| Connaître la santé de chaque projet | Projets actifs avec un point hebdomadaire à jour | 90 % |
| Détecter les dérives tôt | Délai entre le dépassement d’un seuil et l’alerte | 1 jour ouvré |
| Limiter la saisie | Temps de saisie du chef de projet, par projet et par semaine | 10 minutes |
| Anticiper la charge | Horizon de projection fiable | 3 mois ferme, 6 mois pondéré |
| Fiabiliser la facturation | Écart entre le prévu et le facturé du mois | Moins de 5 % |

**Types de projets couverts** : forfait, centre de services agile, run / TMA, régie. Le type choisi détermine les indicateurs affichés et les règles de calcul.

**Hors périmètre**

- Saisir les temps, poser les congés ou établir la paie : ces actions restent dans les outils actuels.
- Émettre les factures : l’application prépare et contrôle, l’outil de gestion émet.
- Remplacer Float pour la planification quotidienne.
- Gérer les tickets et le backlog des projets.
- Évaluer automatiquement les collaborateurs.

## 3. Utilisateurs et droits

Quatre profils se connectent. Le directeur de projet (DP) est un rôle attribué projet par projet : le directeur de La Fabrique le porte aujourd’hui et pourra le déléguer.

| Donnée ou action | Admin | Directeur de La Fabrique | Chef de projet | Finance |
| --- | --- | --- | --- | --- |
| Projets | Paramétrage | Tous | Les siens | Tous |
| Jours consommés, reste à faire | Non | Lecture, ajustement | Lecture, saisie du reste à faire | Lecture |
| Marge du projet | Non | Oui | Les siens (D5) | Oui |
| Coût journalier par profil | Non | Oui | Non | Oui, saisie |
| Notes partagées CP / DP | Non | Oui | Les siennes | Non |
| Confiance et météo personnelle du CP | Non | Oui | Les siennes | Non |
| Staffing | Non | Toute l’entité | Ses équipes | Synthèse en jours |
| Affaires en cours de vente | Non | Oui | Non | Oui |
| Finances de l’entité | Non | Oui | Non | Oui |
| Budget annuel | Non | Lecture, hypothèses | Non | Construction |
| Compétences et disponibilités | Non | Oui | Ses équipes | Non |
| Carrière et entretiens | Non | Oui | Non | Non |
| Comptes, connecteurs, seuils | Oui | Seuils | Non | Non |
| Journal d’accès | Oui | Non | Non | Non |

**Règles**

- Tout ce qui n’est pas explicitement autorisé est refusé.
- Les droits s’appliquent de la même façon à l’écran, dans l’API, dans les exports et dans les totaux.
- Un total qui permettrait de déduire le coût d’une seule personne est masqué.
- L’administrateur gère l’outil sans voir les données financières ou RH.
- Une délégation (congés, absence) a une date de début et de fin.

Deux profils manquent peut-être : la direction en lecture seule et un référent RH. Voir la section 18.

## 4. Sources de données

Chaque donnée a un seul outil maître. L’application lit les outils officiels et n’y écrit rien.

![Diagram: Les outils officiels alimentent un modèle unique, exposé par une seule API (Flux de données · 5 sources, 1 modèle, 1 API)](images/chart-55947f5f1f5c02f7.png)

+ Everwin SX · Temps, factures
+ Float · Staffing prévu
+ Salesforce · RH, carrière
+ SharePoint · Affaires à évaluer
+ GitLab · Pipelines, alertes
+ Connecteurs en lecture seule · Import planifié, contrôle, correspondance des personnes et des projets
+ Données importées · Jamais corrigées dans l’application
+ Données saisies dans l’application (highlighted) · Reste à faire, notes, risques, scénarios, budgets
+ Règles de calcul et contrôle des droits · Une seule définition par indicateur, historique daté
+ API : toutes les fonctions y sont disponibles
+ Écrans et tableaux de bord
+ Exports et outils tiers
+ Everwin SX → Connecteurs en lecture seule
+ Float → Connecteurs en lecture seule
+ Salesforce → Connecteurs en lecture seule
+ SharePoint → Connecteurs en lecture seule
+ GitLab → Connecteurs en lecture seule
+ Connecteurs en lecture seule → Données importées
+ Données importées → Règles de calcul et contrôle des droits
+ Données saisies dans l’application → Règles de calcul et contrôle des droits
+ Règles de calcul et contrôle des droits → API : toutes les fonctions y sont disponibles
+ API : toutes les fonctions y sont disponibles → Écrans et tableaux de bord
+ API : toutes les fonctions y sont disponibles → Exports et outils tiers

| Donnée | Outil maître | Accès | Fréquence visée |
| --- | --- | --- | --- |
| Temps saisis, contrats, factures | Everwin SX | Confirmé ; API ou export à préciser | Quotidienne |
| Staffing, absences planifiées | Float | Confirmé | Toutes les heures |
| Pipelines, déploiements, vulnérabilités | GitLab | Confirmé | Toutes les heures |
| Affaires à évaluer et en réponse | SharePoint | À obtenir | Quotidienne |
| Compétences, carrière, entretiens | Salesforce | À obtenir | Quotidienne |
| Prospects avant évaluation | Inconnu (D4) | À identifier | À définir |
| Reste à faire, points hebdomadaires, notes, risques | Application | Sans objet | Immédiate |
| Coût journalier moyen par profil | Application, saisi par la finance | Sans objet | Annuelle |
| Scénarios, versions de budget | Application | Sans objet | Immédiate |

**Exigences communes aux connecteurs**

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| INT-01 | Relier les identifiants d’une personne, d’un client et d’un projet entre outils | Une table de correspondance ; tout élément non relié est signalé |
| INT-02 | Indiquer la fraîcheur des données | Date du dernier import visible sur chaque écran |
| INT-03 | Continuer à fonctionner si une source est indisponible | Dernière valeur connue, avec un avertissement |
| INT-04 | Rejouer un import sans créer de doublon | Deux imports identiques donnent le même résultat |
| INT-05 | Remplacer un connecteur par un fichier CSV | Même contrôle et même résultat qu’avec l’API |
| INT-06 | Afficher les écarts entre sources | Exemple : une personne planifiée dans Float sans temps saisi |

La correspondance entre outils (INT-01) conditionne tout le reste. Elle doit être testée sur trois projets réels avant de figer le modèle de données.

## 5. Suivi de projet CP / DP (lot 1)

Le chef de projet ouvre un projet et voit sur un seul écran s’il est rentable, facturé, staffé et tenu. Le DP dispose exactement de la même vue.

### Finances, temps et facturation

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| PRJ-01 | Lister mes projets avec santé, dérive, facturation et prochain jalon | Un CP ne voit que ses projets ; la liste se trie par dérive |
| PRJ-02 | Afficher vendu, consommé, reste à faire et atterrissage, en jours et en euros | Le total consommé égale celui d’Everwin sur la même période |
| PRJ-03 | Saisir le reste à faire par lot ou par profil | Chaque valeur est historisée avec auteur et date |
| PRJ-04 | Comparer marge vendue et marge à terminaison | Le détail du calcul s’ouvre depuis le chiffre |
| PRJ-05 | Suivre l’échéancier : prévu, à facturer, facturé, encaissé | Une échéance dépassée et non facturée déclenche une alerte |
| PRJ-06 | Détailler les temps par personne, profil, lot et semaine | Les temps non saisis ou non validés sont signalés |
| PRJ-07 | Gérer les avenants | Le budget initial reste visible à côté du budget révisé |

### Staffing du projet

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| PRJ-08 | Afficher le staffing prévu à 8 semaines, par personne et par profil | Les réservations fermes et provisoires de Float sont distinguées |
| PRJ-09 | Confronter staffing prévu et reste à faire | L’écart en jours est affiché, avec la date de fin qui en résulte |
| PRJ-10 | Déclarer un besoin ou une baisse de charge | Profil, ETP, date et certitude (ferme, probable, hypothèse) sont obligatoires |

### Point hebdomadaire et notes

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| PRJ-11 | Remplir un point hebdomadaire prérempli par les données importées | Moins de 10 minutes ; reprise des valeurs de la semaine précédente |
| PRJ-12 | Coter délais, périmètre et qualité, budget, relation client, avec tendance | Le statut global ne dépasse pas le pire axe sans justification écrite ; un seuil critique franchi impose le rouge, même justifié |
| PRJ-13 | Indiquer la confiance dans le prochain jalon, de 1 à 5 | La dérive de date depuis la semaine précédente est calculée |
| PRJ-14 | Renseigner le pouls d’équipe : charge, ambiance, clarté, conditions | Réponses au niveau de l’équipe, jamais nominatives |
| PRJ-15 | Suivre au plus 3 risques majeurs avec action, porteur et échéance | Une action échue remonte en tête du point suivant |
| PRJ-16 | Tenir un fil de notes CP / DP, avec décisions et actions | Une note est datée, attribuée, recherchable et classée par type |
| PRJ-17 | Demander un arbitrage | Cause, options et échéance obligatoires ; le DP est notifié et la demande reste ouverte jusqu’à sa réponse |

### Avancement selon le type de projet

| Forfait | Centre de services agile | Run / TMA | Régie |
| --- | --- | --- | --- |
| Avancement réel et prévu | Points engagés et livrés | Tickets entrants, sortis, en stock | Jours produits et commandés |
| Reste à faire | Avancement de la version | Respect des délais de service | Fin de commande |
| Jalons atteints | Consommation du budget | Incidents critiques | Renouvellement à prévoir |

### Technique

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| PRJ-18 | Afficher depuis GitLab l’état des pipelines, les déploiements et les vulnérabilités | Données agrégées par projet, aucune mesure par développeur |
| PRJ-19 | Signaler un projet sans dépôt accessible | Cas prévu : dépôt hébergé chez le client |

## 6. Pilotage de l’entité (lot 2)

Le directeur de La Fabrique repère en une minute les projets à traiter, puis descend jusqu’au détail d’un projet sans changer d’outil.

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| ENT-01 | Afficher tous les projets sur une matrice santé et marge | Un clic ouvre le projet, avec la même vue que le CP |
| ENT-02 | Classer les sujets à traiter : arbitrages, dérives, factures en retard, points manquants | Chaque ligne indique la règle qui l’a fait remonter |
| ENT-03 | Consolider CA produit, facturé, marge et carnet de commandes | Les totaux égalent la somme des projets |
| ENT-04 | Mesurer la dépendance aux principaux clients | Part du CA et des ETP par client, avec un seuil d’alerte |
| ENT-05 | Comparer deux périodes, clients, types de projet ou sites | Le filtre choisi reste actif d’un écran à l’autre |
| ENT-06 | Préparer les points de direction | Synthèse exportable en PDF à partir des données du jour |

## 7. Staffing et projections (lot 2)

La projection additionne trois niveaux qui ne sont jamais confondus à l’écran : la charge signée, la charge probable des projets en cours et la charge pondérée des affaires en vente.

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| STF-01 | Visualiser la charge par personne et par semaine | Sous-charge, équilibre et surcharge se lisent sans ouvrir le détail |
| STF-02 | Comparer capacité et charge par profil et par site, à 3, 6 et 12 mois | Congés et jours fériés sont déduits de la capacité |
| STF-03 | Intégrer les affaires en vente avec leur probabilité | Charge brute et charge pondérée sont toutes deux visibles |
| STF-04 | Simuler un scénario : affaire gagnée, affaire perdue, baisse d’un client, départ, embauche | Un scénario ne modifie jamais les données réelles ni Float |
| STF-05 | Lister les personnes bientôt disponibles et les besoins non couverts | Proposition par compétence et disponibilité, décision humaine |
| STF-06 | Mesurer l’écart entre staffing prévu et temps réel | Écart par projet et par mois |

Le besoin minimal pour intégrer une affaire est : client, type, montant, jours par profil, date de démarrage et probabilité. Si SharePoint ne contient pas ces champs, ils sont saisis dans l’application.

## 8. RH, carrière et anticipation (lot 4)

Ce module aide à préparer les recrutements et les formations. Il ne note pas les personnes et n’établit aucun classement.

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| RH-01 | Consulter la fiche d’un collaborateur : poste, site, compétences, projets, souhaits | Accès réservé au directeur de La Fabrique et journalisé |
| RH-02 | Tenir une matrice de compétences | Niveau déclaré par le collaborateur, puis validé en entretien |
| RH-03 | Suivre les échéances : entretiens, fins de période d’essai, formations | Rappel à 30 jours |
| RH-04 | Repérer les compétences portées par une seule personne | Liste par technologie et par client |
| RH-05 | Croiser besoins à 6 mois et compétences disponibles | Résultat en ETP par profil, avec les hypothèses utilisées |
| RH-06 | Comparer trois réponses à un besoin : former, recruter, sous-traiter | Délai et coût estimés pour chaque option |
| RH-07 | Suivre un plan de recrutement et un plan de formation | Chaque ligne est reliée au besoin qui la justifie |

**Interdits** : importer des salaires individuels, des motifs d’absence ou des données de santé ; déduire une performance individuelle de GitLab ou des temps saisis.

## 9. Finance, facturation et budget (lot 3)

La finance suit la facturation de l’année et construit le budget suivant à partir du réalisé, du carnet et des affaires en vente.

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| FIN-01 | Consolider CA, coûts et marge par mois, client, type de projet et site | Rapprochement mensuel avec Everwin ; tout écart est listé |
| FIN-02 | Lister la facturation à faire ce mois-ci et à venir sur 12 mois | Chaque ligne a un montant, une date, un responsable et un statut |
| FIN-03 | Identifier la production non facturée et la facturation d’avance | Calcul par projet, exportable |
| FIN-04 | Suivre les retards d’encaissement, si la donnée est disponible | Balance par ancienneté |
| FIN-05 | Prévoir l’atterrissage annuel | Réalisé, carnet et pondéré sont séparés |
| FIN-06 | Construire le budget N+1 à partir de N | Les hypothèses sont explicites : effectif, taux d’activité, tarif moyen, coûts |
| FIN-07 | Comparer plusieurs versions du budget | Une version validée est figée ; toute révision crée une nouvelle version |
| FIN-08 | Suivre le budget face au réalisé chaque mois | L’écart se décompose en volume, prix et coût |
| FIN-09 | Figer un mois clos | Une correction ultérieure est tracée et ne change pas le mois figé |
| FIN-10 | Exporter en CSV et XLSX | L’export respecte les droits du profil |

## 10. Indicateurs

Chaque indicateur a une seule formule, commune à tous les écrans. Les définitions ci-dessous sont proposées et doivent être validées par la finance.

| Indicateur | Formule | Source |
| --- | --- | --- |
| Atterrissage en jours | Consommé + reste à faire | Everwin, application |
| Dérive en jours | Atterrissage − budget révisé | Application |
| Avancement | Consommé ÷ atterrissage | Everwin, application |
| CA produit, forfait | Montant du contrat × avancement | Everwin, application |
| CA produit, régie et services au temps passé | Jours facturables × tarif journalier | Everwin |
| Production à facturer | CA produit − facturé, si positif | Everwin, application |
| Facturation d’avance | Facturé − CA produit, si positif | Everwin, application |
| Marge vendue | (Montant du contrat − coût prévu) ÷ montant du contrat | Application |
| Marge à terminaison | (Montant du contrat − coût du consommé − coût du reste à faire − achats) ÷ montant du contrat | Everwin, application |
| Tarif journalier réalisé | CA produit ÷ jours consommés | Everwin, application |
| Taux d’activité congés exclus (TACE) | Jours facturables ÷ jours ouvrés hors congés | Everwin |
| Charge pondérée | Charge signée + Σ (charge de l’affaire × probabilité) | Float, SharePoint |
| Écart de capacité | Capacité disponible − charge pondérée | Float, SharePoint |
| Couverture du budget | (Facturé + reste à produire signé + pondéré) ÷ objectif annuel | Everwin, SharePoint |
| Fiabilité du staffing | 1 − (Σ écarts absolus ÷ jours prévus) | Float, Everwin |
| Dépendance client | CA du client ÷ CA de l’entité | Everwin |
| Taux d’intercontrat | Jours sans affectation ÷ jours ouvrés hors congés, sur les seules personnes facturables | Float |
| Carnet de commandes | Σ montant du contrat × (1 − avancement) | Everwin, application |

**Seuils proposés, modifiables par le directeur**

| Indicateur | Orange | Rouge |
| --- | --- | --- |
| Dérive en jours | Au-delà de 5 % du budget | Au-delà de 10 % |
| Marge à terminaison | 3 points sous la marge vendue | 8 points sous la marge vendue |
| Échéance non facturée | 5 jours de retard | 15 jours de retard |
| Charge d’une personne | Moins de 80 % ou plus de 100 % | Moins de 50 % ou plus de 120 % |
| Point hebdomadaire | 1 semaine manquante | 2 semaines manquantes |
| Taux d’intercontrat hebdomadaire | Au-delà de 10 % | Au-delà de 15 % |
| Reste à faire non actualisé | Plus de 2 semaines | Plus de 4 semaines |
| Consommé supérieur au budget révisé | Sans objet | Dès le premier jour, quel que soit le reste à faire |
| Taux d’activité (TACE) | Sous la cible de 85 % | À définir |
| CA produit mensuel | Sous 150 k€, pour une cible de 150 à 200 k€ | À définir |

Les statistiques accompagnent toute la navigation : chaque liste affiche ses totaux, sa tendance sur 12 mois et un accès au détail.

## 11. Aide à la décision et IA

Les règles calculent, l’IA explique et propose, une personne décide. L’application reste entièrement utilisable quand l’IA est désactivée.

Les alertes de seuil et les projections sont des calculs classiques, sans IA. L’IA intervient là où il faut résumer, repérer un signal diffus ou comparer des options.

| Réf. | Fonction | Profil | Critère d’acceptation | Lot |
| --- | --- | --- | --- | --- |
| IA-01 | Rédiger une proposition de synthèse du point hebdomadaire | CP | Le CP corrige et valide ; rien n’est publié sans lui | 1 |
| IA-02 | Signaler une dérive naissante : consommation qui accélère, jalon qui glisse, reste à faire peu crédible | CP, DP | Signaux et période cités ; moins de 30 % de fausses alertes, sinon la fonction est retirée | 1 |
| IA-03 | Préparer le point CP / DP à partir des notes et des actions ouvertes | DP | Chaque élément renvoie à la note d’origine | 1 |
| IA-04 | Proposer des affectations pour un besoin non couvert | Directeur | Critères et pondération affichés : disponibilité, compétence, continuité, souhait | 2 |
| IA-05 | Comparer des scénarios et résumer leurs conséquences | Directeur | Impacts calculés par l’application : date, marge, charge | 2 |
| IA-06 | Estimer la charge d’une affaire à partir de projets comparables | Directeur | Au moins 3 projets cités ; fonction inactive sous 10 projets comparables | 2 |
| IA-07 | Commenter la clôture du mois et les écarts au budget | Finance, directeur | Chaque phrase renvoie à son indicateur | 3 |
| IA-08 | Répondre à une question posée en langage courant | Tous | Réponse limitée aux droits du profil, avec les données utilisées | 3 |
| IA-09 | Résumer les écarts entre besoins et compétences de l’équipe | Directeur | Résultat collectif ; aucune note ni classement de personne | 4 |

### Garde-fous

| Réf. | Règle | Contrôle |
| --- | --- | --- |
| IAG-01 | Aucun chiffre affiché ne vient du modèle | Les valeurs sont insérées par l’application et testées |
| IAG-02 | Toute suggestion montre ses sources et se distingue d’une donnée établie | Vérifié à la recette de chaque fonction |
| IAG-03 | Le filtrage des droits a lieu avant l’envoi au modèle | Test d’intrusion avant IA-08 |
| IAG-04 | Les noms de personnes et de clients sont remplacés par des codes avant l’envoi | Test automatique sur chaque requête, y compris les notes libres |
| IAG-05 | Chaque appel est journalisé : fonction, utilisateur, données, coût | Plafond mensuel appliqué ; au-delà, l’IA s’arrête, pas l’application |
| IAG-06 | Chaque fonction peut être coupée séparément | Recette complète avec toute l’IA désactivée |
| IAG-07 | Un clic suffit pour signaler une suggestion inutile ou fausse | Taux d’acceptation suivi par fonction ; révision après 3 mois sous le seuil |
| IAG-08 | Le fournisseur est remplaçable | Un seul point d’accès aux modèles dans le code |

Les notes personnelles du CP, les données RH individuelles et le pouls d’équipe ne sont jamais envoyés à un modèle. Le règlement européen sur l’IA encadre les usages liés à l’emploi : IA-04 et IA-09 doivent être qualifiées par un juriste avant leur conception.

## 12. Écrans et design

Aucun écran n’est développé sans maquette validée. La validation porte sur des données réalistes, y compris les cas vides, en erreur et surchargés.

| Écran | Profil | Représentations principales | Lot |
| --- | --- | --- | --- |
| Mes projets | CP | Liste dense, mini-courbes de dérive, prochains jalons | 1 |
| Fiche projet | CP, DP | Courbe vendu / consommé / atterrissage, échéancier, staffing à 8 semaines | 1 |
| Point hebdomadaire | CP, DP | Formulaire prérempli, évolution des cotations | 1 |
| Notes et décisions | CP, DP | Fil chronologique, actions ouvertes | 1 |
| Dashboard Projets | Directeur | Dérive par projet, marge selon la dérive, liste des projets | 2 |
| Dashboard Staffing et ressources | Directeur | Carte de chaleur par personne, courbe capacité et charge | 2 |
| Scénarios | Directeur | Comparaison de deux projections | 2 |
| Dashboard Finance | Directeur, finance | CA produit et cible, facturation à venir, marge par projet | 2 |
| Facturation | Finance | Calendrier à 12 mois, production à facturer, retards | 3 |
| Budget | Finance | Passage de N à N+1, budget et réalisé | 3 |
| Compétences et besoins | Directeur | Matrice de compétences, besoins à 6 mois | 4 |
| Fiche collaborateur | Directeur | Parcours, échéances, souhaits | 4 |
| Administration | Admin | État des connecteurs, comptes, journal d’accès | 1 |

### Page d’accueil par profil

À la connexion, chacun arrive sur la page de son profil. Elle montre dans cet ordre les alertes, les actions attendues, puis les chiffres clés avec leur tendance.

| Profil | Alertes | Actions attendues | Chiffres clés | Lot |
| --- | --- | --- | --- | --- |
| Chef de projet | Projets en dérive, factures en retard, trou de staffing à venir | Point hebdomadaire à remplir, reste à faire à actualiser, actions échues | Dérive, marge et facturation de ses projets | 1 |
| Directeur de La Fabrique | Uniquement les projets à problème, avec les chiffres qui imposent d’agir : dérive, marge perdue, aggravation de la semaine ; puis alertes de staffing | Par projet : arbitrage, intervention ou décision, avec sa cause, ses options et son échéance ; puis relances | Marge perdue, jours au-delà du vendu, décisions attendues, facturation en retard ; activité à 4 semaines et chiffres de la BU | 1, puis 2 |
| Finance | Échéances dépassées, écarts de rapprochement, atterrissage sous le budget | Factures à émettre, mois à clôturer | Facturé et prévu du mois, production à facturer, atterrissage | 3 |
| Admin | Import en échec, données périmées, identifiants non reliés | Correspondances à compléter, comptes à valider | Fraîcheur des sources, coût mensuel de l’IA | 1 |

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| ACC-01 | Ouvrir la page d’accueil du profil dès la connexion | Alertes visibles sans défilement, page affichée en moins de 2 secondes |
| ACC-02 | Changer de vue quand on cumule plusieurs rôles | Le dernier choix est conservé ; un DP voit d’abord ses projets |
| ACC-03 | Classer les alertes par gravité, puis par ancienneté | 5 alertes au plus à l’écran, puis un lien vers la liste complète |
| ACC-04 | Expliquer chaque alerte | Règle déclenchée, valeur, seuil et lien vers l’action à mener |
| ACC-05 | Accuser réception d’une alerte ou la reporter | Le report a une date de fin ; l’alerte revient si la situation s’aggrave |
| ACC-06 | Afficher une page utile quand rien n’est en alerte | Prochaines échéances et date du dernier contrôle |
| ACC-07 | Envoyer un résumé par e-mail | Au plus un message par jour, hors alerte critique ; désactivable |
| ACC-08 | Surveiller le mécanisme d’alerte lui-même | L’administrateur est prévenu si aucun contrôle n’a tourné depuis 24 heures |
| ACC-09 | Présenter au directeur chaque projet critique comme une décision à prendre | Chiffres, cause, options et échéance visibles sans ouvrir le projet ; un projet sous contrôle n’apparaît pas |
| ACC-10 | Passer un projet en rouge dès qu’un seuil critique est franchi, même sans action du chef de projet | Statut recalculé à chaque import ou saisie ; le projet remonte chez le directeur avec la mention « Aucune analyse du chef de projet » ; aucune saisie ne peut masquer ce rouge |
| ACC-11 | Montrer au directeur l’activité des 4 semaines suivantes et les alertes de staffing | Par semaine : personnes en affectation ferme, provisoire, en congés, sans mission, et taux d’intercontrat ; aucun motif d’absence affiché |
| ACC-12 | Afficher les chiffres de pilotage de la BU | TACE, intercontrat, congés, CA produit, marge, tarif journalier réalisé, carnet de commandes, facturation du mois ; cible ou référence à côté de la valeur quand elle existe |

### Dashboards du directeur

Le directeur analyse dans trois dashboards : projets, staffing et ressources, finance. Son accueil en est le résumé et ne contient aucun calcul propre.

| Réf. | Exigence | Critère d’acceptation | Lot |
| --- | --- | --- | --- |
| DAS-01 | Construire l’accueil à partir des trois dashboards | Chaque chiffre de l’accueil est identique dans son dashboard ; un clic ouvre ce dashboard | 1 |
| DAS-02 | Dashboard Projets : quels projets dérivent, et ce qu’ils coûtent | Santé, dérive par projet, marge selon la dérive, liste complète | 1 |
| DAS-03 | Dashboard Staffing et ressources : qui est disponible, où il manque du monde | Charge et capacité à 12 semaines, personnes libres ou en surcharge, jours libres et besoins par profil | 2 |
| DAS-04 | Dashboard Finance : ce que la BU produit, facture et gagne | CA produit face à la cible, facturation à venir, marge et facturation par projet, dépendance aux clients | 2 |
| DAS-05 | Filtrer chaque dashboard | Période, site, client, profil ou chef de projet selon le sujet ; totaux et graphiques suivent le filtre | 1, puis 2 |

**Règles de design**

- Un indicateur s’affiche avec sa valeur, sa cible et sa tendance. Une mini-courbe ou une jauge suffit souvent.
- Un grand graphique est réservé à une question : évolution, comparaison ou répartition. Un graphique par chiffre rendrait l’écran illisible.
- Un écran répond à une question principale, visible sans défilement sur un écran de 1 440 px de large.
- La couleur n’est jamais le seul signal : un statut a aussi un libellé ou une forme.
- Tout graphique donne accès à ses données sous forme de tableau.
- Accessibilité visée : WCAG 2.2, niveau AA.
- Priorité au poste de travail ; le point hebdomadaire et les notes sont aussi utilisables sur mobile.
- Le design system est défini avant le premier écran : couleurs, typographie, tableaux, indicateurs, graphiques, formulaires, alertes.

L’interface applique la charte Conserto à une structure d’outil de gestion : navigation latérale, barre supérieure, tableaux denses, cartes d’indicateurs. Police Plus Jakarta Sans, bleu nuit #01031B pour la structure, rose #D8346E réservé à l’action principale et à la sélection. Le rose ne signale jamais une alerte : il serait confondu avec le rouge.

### Thèmes clair et sombre

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| DES-01 | Ouvrir l’application en thème clair par défaut | Le réglage du système ne force pas le thème sombre |
| DES-02 | Choisir le thème clair ou sombre | Choix conservé d’une session à l’autre |
| DES-03 | Afficher les graphiques en clair par défaut, même dans le thème sombre | Une option séparée permet de les passer en sombre |
| DES-04 | Définir une palette de graphiques propre à chaque thème | Contraste d’au moins 3:1 entre chaque tracé et son fond, contrôlé dans les deux thèmes |
| DES-05 | Exporter et imprimer en clair | Même rendu quel que soit le thème choisi |

## 13. Socle technique

La pile demandée est disponible en versions stables. Deux contraintes sont à intégrer dès le départ : le rythme de mise à jour de Symfony et la compatibilité de quelques extensions avec PHP 8.6.

| Composant | Choix | Point d’attention |
| --- | --- | --- |
| Framework | Symfony 8.2 | [Maintenu jusqu’à fin juillet 2027](https://symfony.com/releases) : prévoir la montée vers 8.3, puis vers 8.4 LTS |
| Langage | PHP 8.6 | Vérifier chaque dépendance avant de l’adopter |
| Serveur | FrankenPHP et Caddy | [PHP 8.6 par défaut depuis la version 1.14](https://newreleases.io/project/github/php/frankenphp/release/v1.14.0) ; redis et apcu n’avaient pas encore de version compatible publiée |
| API | API Platform, contrat OpenAPI | La version 5.0 fonctionne avec Symfony 8.2 ; PHP 8.6 reste à vérifier |
| Base de données | PostgreSQL | Sert aussi aux files et au cache au départ, ce qui évite l’extension redis |
| Interface | Twig, Stimulus, Live Components | Rapide à réaliser seul ; à comparer avec un client JavaScript séparé (ADR-02) |
| Graphiques | Bibliothèque unique, à choisir | Doit couvrir cartes de chaleur et séries longues |
| Traitements planifiés | Messenger et Scheduler | Imports isolés des requêtes des utilisateurs |
| Environnements | Docker en local, PaaS ensuite | Même image de la recette à la production |
| Intégration continue | GitLab CI ou GitHub Actions | Dépend de l’hébergement du code (D2) |

### API

| Réf. | Exigence | Critère d’acceptation |
| --- | --- | --- |
| API-01 | Toute action possible à l’écran est possible par l’API | Un test échoue si une fonction n’a pas d’opération correspondante |
| API-02 | Interface et API partagent les mêmes règles métier et les mêmes droits | Tests de droits exécutés sur les deux accès |
| API-03 | Versionner et documenter l’API | Contrat OpenAPI publié à chaque livraison |
| API-04 | Isoler les données RH et financières | Périmètres d’accès distincts, refusés par défaut |

### Domaines et objets principaux

| Domaine | Objets |
| --- | --- |
| Projet | Client, projet, contrat, lot, avenant, jalon, reste à faire |
| Suivi | Point hebdomadaire, cotation, note, décision, action, risque, arbitrage |
| Temps et staffing | Collaborateur, profil, capacité, affectation, temps, absence |
| Commerce | Affaire, probabilité, charge estimée |
| Finance | Échéance, facture, coût par profil, mois clos, budget, hypothèse |
| RH | Compétence, niveau, souhait, entretien, formation, besoin |
| Intégration | Source, import, correspondance d’identifiants, anomalie |
| Statistiques | Faits quotidiens par projet, personne et affaire ; axes temps, client, site, type |

### Décisions d’architecture à rédiger

1. ADR-01 : application unique découpée en modules, plutôt que plusieurs services.
2. ADR-02 : interface Twig ou client JavaScript consommant l’API.
3. ADR-03 : modèle de statistiques séparé et historisation quotidienne.
4. ADR-04 : format commun des connecteurs et secours par fichier.
5. ADR-05 : hébergement de production.

### Exigences de qualité

| Sujet | Cible proposée |
| --- | --- |
| Affichage d’un tableau de bord | Moins de 2 secondes pour 95 % des requêtes |
| Volume de référence | 50 collaborateurs, 100 projets, 5 ans d’historique |
| Disponibilité | 99,5 % en heures ouvrées |
| Perte de données maximale | 24 heures |
| Rétablissement | 1 jour ouvré |
| Tests | Toutes les règles de calcul et tous les droits sont couverts |

## 14. Sécurité, données personnelles et hébergement

L’application réunit des données financières, commerciales et RH. Elle entre donc dans le périmètre de sécurité de Conserto, certifiée ISO 27001.

### Sécurité

| Réf. | Exigence |
| --- | --- |
| SEC-01 | Connexion par le compte d’entreprise, avec double authentification ; fournisseur d’identité à confirmer |
| SEC-02 | Fermeture automatique de l’accès au départ d’un collaborateur |
| SEC-03 | Journal des consultations RH, des exports et des changements de droits |
| SEC-04 | Chiffrement en transit et au repos ; secrets hors du code |
| SEC-05 | Un compte de connexion par source, révocable et en lecture seule si l’outil le permet. Sinon, le connecteur bloque toute écriture et un test le vérifie : un jeton Float a les mêmes droits que le propriétaire du compte |
| SEC-06 | Analyse des dépendances et des images à chaque livraison |
| SEC-07 | Sauvegarde quotidienne chiffrée et test de restauration trimestriel |
| SEC-08 | Aucune donnée réelle en développement, en démonstration ou dans un outil d’IA non validé par la décision D8 |

### Données personnelles

- **Analyse d’impact.** La CNIL [l’exige pour les traitements RH qui établissent des profils](https://www.cnil.fr/sites/default/files/atoms/files/liste-traitements-avec-aipd-requise-v2.pdf). Une [exemption existe sous 250 salariés](https://www.CNIL.fr/sites/cnil/files/atoms/files/liste-traitements-aipd-non-requise.pdf), sauf en cas de profilage. Le délégué à la protection des données doit trancher avant le lot 4.
- **Information des salariés et du CSE.** À vérifier avec les RH avant toute mise en service, dès le lot 1 : les temps et le staffing sont nominatifs.
- **Conservation.** Durées à fixer par catégorie. Proposition : confiance et météo personnelle, 12 mois.
- **Notes libres.** Un rappel invite à écrire des faits. Les personnes concernées peuvent demander l’accès à ces notes.

### Hébergement

Railway convient à une démonstration en données fictives. Pour des données réelles, trois points doivent être acceptés par le responsable sécurité :

- Railway annonce [SOC 2 Type II et SOC 3](https://docs.railway.com/enterprise/compliance), sans mention trouvée d’une certification ISO 27001 propre ; à confirmer auprès de l’hébergeur.
- L’hébergement peut être fixé à Amsterdam, mais [les journaux sont stockés aux États-Unis](https://station.railway.com/questions/processing-and-remote-access-countries-f-dc86f4ec), selon une réponse du support.
- Un accord de sous-traitance des données est à signer au nom de Conserto, pas d’une personne.

L’image Docker rend l’application déplaçable. La solution de repli est un hébergeur européen certifié ISO 27001 ou l’infrastructure de Conserto.

## 15. Méthode de réalisation

Le projet suit le développement piloté par les spécifications (SDD), outillé par bear-craft (version 10, anciennement claude-craft). Une étape ne commence que si le contrôle précédent est passé.

| Étape | Livrables | Contrôle de sortie |
| --- | --- | --- |
| 1. Analyse | Cahier des charges, glossaire, inventaire des données | Prototype : seuils PT-01 à PT-08 validés. Outil réel : décisions D1 à D8 prises. Aucune exigence sans critère d’acceptation |
| 2. Planification | Exigences produit, epics, récits utilisateurs estimés | Chaque récit est relié à une référence de ce document et testable |
| 3. Design | Maquettes, design system, modèle de données, contrats d’API, ADR | Maquettes validées ; chaque exigence tracée vers un écran, une opération et une donnée |
| 4. Réalisation | Code, tests, documentation, livraison | Tests verts, contrôle des droits, conformité à la maquette, recette du directeur |

**Un récit est prêt** quand il a un objectif, des critères d’acceptation, une maquette validée, ses règles de calcul et un jeu de données fictif.

**Un récit est terminé** quand ses tests passent, que l’API expose la fonction, que les droits sont vérifiés et que la documentation est à jour.

Toute évolution modifie d’abord la spécification, puis le code. Les références (PRJ-01, FIN-02…) restent stables pour garantir la traçabilité. Le prototype suit les mêmes étapes, limitées à son périmètre.

### Passage à Claude Code

Les développements démarrent dans un dépôt neuf, avec ce document exporté en Markdown comme source unique.

1. `/bear-workflow:init` : analyser le projet et choisir le niveau de formalisme.
2. `/bear-workflow:plan` : produire les exigences et le backlog du seul prototype.
3. `/bear-gate:check backlog` : vérifier que chaque récit cite une référence de ce document.
4. `/bear-workflow:design` : fixer l’architecture, le modèle de données et les contrats d’API, une fois les maquettes validées.
5. `/bear-workflow:start 1`, puis `/bear-workflow:implement` : réaliser le premier sprint.

Le backlog de l’outil réel n’est produit qu’après la décision de lancer.

## 16. Lotissement

Le prototype occupe le lot 0 et se termine par une décision : lancer, ajuster ou arrêter. Chaque lot suivant est utilisable seul. Le lot 1 suffit déjà à remplacer un reporting hebdomadaire manuel.

![Diagram: Un prototype pour décider, puis un module par lot (Lotissement · 5 lots, 5 conditions de passage)](images/chart-06582205d00aeed3.png)

*The text below describes the image above and may be incomplete or inexact.*

+ Contenu du lot
+ Condition pour passer au lot suivant
+ Lot 0 · Prototype · 4 écrans en données fictives, test des sources à part
+ Signaux positifs (PT-01 à PT-08) · Mandat et hébergement validés
+ Lot 1 · Suivi de projet CP / DP (highlighted) · Finances, temps, staffing, notes ; Everwin, Float, GitLab
+ 4 semaines de points hebdomadaires · Chiffres conformes à Everwin
+ Lot 2 · Entité, staffing et projections · Vue consolidée, capacité, scénarios ; SharePoint
+ Projection comparée au réel sur un trimestre
+ Lot 3 · Finance et budget · Facturation, atterrissage, budget de l’année suivante
+ Un mois clos et rapproché avec la finance
+ Lot 4 · RH, carrière et anticipation · Compétences, échéances, recrutement ; Salesforce
+ Avant d’ouvrir : avis protection des données et accord RH
+ Lot 0 · Prototype → Lot 1 · Suivi de projet CP / DP
+ Lot 1 · Suivi de projet CP / DP → Lot 2 · Entité, staffing et projections
+ Lot 2 · Entité, staffing et projections → Lot 3 · Finance et budget
+ Lot 3 · Finance et budget → Lot 4 · RH, carrière et anticipation

Les dates et les charges ne sont pas fixées : elles dépendent du temps disponible pour le projet et du résultat du test des données.

## 17. Risques

Les deux risques les plus graves ne sont pas techniques : l’absence de mandat et la qualité des données sources.

| Risque | Probabilité | Impact | Réponse |
| --- | --- | --- | --- |
| Connexion à des données internes sans autorisation | Moyenne | Très fort | Données fictives jusqu’à la décision D1 |
| Données Everwin insuffisantes pour calculer une marge au forfait | Forte | Fort | Test sur 3 projets en lot 0 ; coûts par profil saisis dans l’application |
| Projets et personnes nommés différemment selon l’outil | Forte | Fort | Table de correspondance et liste des anomalies |
| Chefs de projet qui y voient une double saisie | Moyenne | Fort | Préremplissage, 10 minutes maximum, abandon du reporting actuel |
| Outil perçu comme une surveillance | Moyenne | Fort | Pas de mesure individuelle, information préalable des équipes |
| Périmètre trop large pour une personne seule | Forte | Fort | Un lot en service avant d’ouvrir le suivant |
| Outil dépendant d’une seule personne | Forte | Moyen | Documentation, second mainteneur désigné avant la production |
| Affaires en vente absentes ou mal renseignées | Forte | Moyen | Saisie minimale dans l’application |
| Outil du marché ou module existant suffisant | Moyenne | Moyen | Comparaison rapide avec Power BI et les rapports d’Everwin et Float en lot 0 |
| Données internes transmises à un fournisseur d’IA | Moyenne | Très fort | Décision D8, codes à la place des noms, journal des appels |
| Alertes trop nombreuses, donc ignorées | Forte | Moyen | 5 alertes affichées au plus, fausses alertes mesurées, seuils ajustables |

## 18. Points à compléter

**Bloquants avant le lot 1**

- [ ] Obtenir un export réel d’Everwin : quels champs, quel niveau de détail, quels montants ?
- [ ] Lister les projets actifs avec leur type, leur chef de projet et leur identifiant dans chaque outil.
- [ ] Savoir où sont aujourd’hui le budget vendu, le découpage en lots et l’échéancier de chaque contrat.
- [ ] Faire valider les formules de la section 10 par la finance.
- [ ] Confirmer le tarif journalier moyen réalisé. Avec 25 personnes facturables à 85 % d’activité, la cible de 150 à 200 k€ par mois suppose un tarif de 390 à 520 €.
- [ ] Fixer la durée d’une journée et la règle de conversion entre Float et Everwin.
- [ ] Confirmer le fournisseur d’identité de l’entreprise.
- [ ] Faire créer le jeton Float par le propriétaire du compte : lui seul en a le droit.

**Avant les lots suivants**

- [ ] Identifier l’outil de suivi des prospects et des clients avant SharePoint.
- [ ] Définir l’échelle de probabilité des affaires et qui la renseigne.
- [ ] Décrire la construction actuelle du budget : calendrier, format, validation.
- [ ] Vérifier ce que Salesforce contient réellement sur les compétences et les entretiens.
- [ ] Décider d’un accès en lecture pour la direction et pour un référent RH.
- [ ] Préciser si Nantes et Rennes ont des règles ou des droits différents.

**À chiffrer**

- [ ] Temps disponible par semaine pour le projet.
- [ ] Coût mensuel d’hébergement, de sauvegarde et de supervision.
- [ ] Responsable de la maintenance après la mise en service.

## Sources

- [Versions de Symfony](https://symfony.com/releases)
- [Notes de version de FrankenPHP 1.14](https://newreleases.io/project/github/php/frankenphp/release/v1.14.0)
- [Sortie de PHP 8.6](https://www.php.net/releases/8_6_0)
- [CNIL, traitements avec analyse d’impact requise](https://www.cnil.fr/sites/default/files/atoms/files/liste-traitements-avec-aipd-requise-v2.pdf)
- [CNIL, traitements sans analyse d’impact requise](https://www.CNIL.fr/sites/cnil/files/atoms/files/liste-traitements-aipd-non-requise.pdf)
- [Conformité de Railway](https://docs.railway.com/enterprise/compliance)
- [Réponse du support Railway sur la localisation](https://station.railway.com/questions/processing-and-remote-access-countries-f-dc86f4ec)
- [bear-craft](https://github.com/TheBeardedBearSAS/bear-craft)
