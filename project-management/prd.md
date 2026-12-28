# Document d'exigences produit (PRD) — Pilotage de La Fabrique, prototype (lot 0)

## Informations sur le document

| Champ | Valeur |
|-------|-------|
| **Nom du produit** | Pilotage de La Fabrique |
| **Version** | 0.1 |
| **Date** | 2026-12-28 |
| **Auteur** | Thibaut Monier (rédaction assistée) |
| **Statut** | Brouillon |
| **Source unique** | `Cahier des charges — Pilotage de La Fabrique/Cahier des charges — Pilotage de La Fabrique.md` (CDC, 23/12/2026) |
| **Analyse** | `project-management/analysis/` (2026-12-28) |
| **Maquettes** | `design/maquettes/` (v0, validées le 24/12/2026) |

> Chaque exigence FR-xxx et NFR-xxx renvoie à une référence stable du CDC (PRJ-xx, ACC-xx, INT-xx…).
> Toute évolution modifie d'abord le CDC, puis ce PRD, puis le code (CDC §15).

---

## 1. Résumé exécutif

### 1.1 Objectif
Construire un prototype de 4 écrans, en données fictives, qui permet de **décider** si l'outil de pilotage réel
mérite d'être lancé : lancer, ajuster ou arrêter. Le prototype répond aux huit questions PT-01 à PT-08 et devient
la v0 de l'outil réel si la décision est de lancer.

### 1.2 Contexte
La Fabrique (≈ 30 personnes dont 25 facturables, Nantes et Rennes) réalise des projets au forfait et des centres
de services pour Conserto. Ses données de pilotage sont réparties dans cinq outils (Everwin SX, Float, GitLab,
SharePoint, Salesforce) ; le reporting hebdomadaire est manuel. Le développement est personnel, hors temps de
travail, sur un dépôt privé (D2, proposé) ; s'il est concluant, le code est transmis en totalité à Conserto.

### 1.3 Périmètre
**Dans le prototype** : accueil du chef de projet et du directeur, fiche projet, point hebdomadaire et notes,
liste des projets, deux profils simulés avec leurs droits, import par fichier, design system clair/sombre.
**Hors prototype** : dashboards Staffing et Finance (maquettés seulement), budget, RH, connexion d'entreprise,
imports automatiques, e-mails, accueils finance et administrateur. Détail en section 7 (Scope).

---

## 2. Problem Statement

### 2.1 Situation actuelle
The problem: aucun outil ne donne à lui seul la marge d'un projet, la charge à venir et l'état de la facturation.
Le chef de projet reconstruit chaque semaine son reporting à partir d'Everwin (temps, factures), de Float
(staffing) et de ses propres fichiers ; le directeur de La Fabrique consolide ces reportings pour repérer les
projets en difficulté. Les dérives sont découvertes tard, souvent après le dépassement du budget, et les
échéances de facturation dépassées ne remontent pas automatiquement. Les noms des projets et des personnes
diffèrent d'un outil à l'autre, ce qui rend tout rapprochement manuel.

### 2.2 Points de douleur (pain points)
| Point de douleur | Impact | Utilisateurs concernés |
|------------|--------|----------------|
| Reporting hebdomadaire manuel, ressaisi depuis plusieurs outils | Élevé | Chef de projet |
| Dérive en jours et marge à terminaison invisibles avant la fin du projet | Élevé | Chef de projet, directeur |
| Projets à traiter noyés dans des reportings homogènes | Élevé | Directeur de La Fabrique |
| Échéances non facturées détectées tardivement | Moyen | Chef de projet, finance |
| Projets et personnes nommés différemment selon l'outil | Moyen | Tous |
| Arbitrages et décisions CP/DP dispersés dans les e-mails | Moyen | Chef de projet, directeur |

### 2.3 Opportunité
Un écran unique par projet, prérempli par les données importées, remplace le reporting manuel (< 10 minutes par
projet et par semaine) et donne au directeur une liste courte de décisions à prendre. Le prototype vérifie cette
opportunité à faible coût, sur données fictives, avant tout accès aux données réelles.

---

## 3. Goals & Success Metrics

### 3.1 Objectifs métier (goals)
- **Objectif principal** : obtenir une décision lancer / ajuster / arrêter fondée sur des mesures (PT-01 à PT-08).
- **Objectifs secondaires** :
  - Prouver que le point hebdomadaire prend moins de 10 minutes (PT-04).
  - Prouver que le directeur trouve les projets en difficulté en moins d'une minute (PT-05).
  - Livrer un code conservable comme v0 : modules, modèle de données du lot 1, droits, tests, CI (CDC « Un code conservé »).
  - Estimer l'effort du lot 1 à partir de mesures réelles (PT-08).

### 3.2 Objectifs utilisateur
- En tant que chef de projet (P-001), je veux voir sur un seul écran si mon projet est rentable, facturé, staffé et tenu afin de ne plus construire de reporting à la main.
- En tant que chef de projet (P-001), je veux remplir un point hebdomadaire prérempli afin d'y passer moins de 10 minutes.
- En tant que directeur de La Fabrique (P-002), je veux que l'accueil me présente chaque projet critique comme une décision à prendre afin d'agir sans ouvrir chaque projet.
- En tant que directeur de La Fabrique (P-002), je veux voir l'activité des 4 semaines suivantes et les chiffres de la BU afin d'anticiper l'intercontrat.

### 3.3 Indicateurs clés de performance (KPI, success metrics)

Métriques du prototype (seuils proposés par le CDC, à valider avant de commencer) :

| KPI | Valeur actuelle | Cible | Échéance |
|-----|------------------|--------|----------|
| PT-04 — Durée du point hebdomadaire, second essai, 2 CP | Inconnue (reporting manuel) | < 10 minutes | Fin du prototype |
| PT-05 — Temps pour désigner les 3 projets en difficulté parmi 12 | Inconnu | < 1 minute | Fin du prototype |
| PT-01 — Consommé retrouvé à l'identique sur 3 projets Everwin | Non mesuré | 100 % ; manques listés | Avant décision |
| PT-02 — Lignes reliées entre Everwin, Float et GitLab sur 3 projets | Non mesuré | ≥ 90 %, reste corrigé à la main | Avant décision |
| PT-07 — Synthèses IA-01 gardées avec retouches mineures | — | ≥ 7 sur 10 | Fin du prototype |
| PT-06 — Écrans servis par l'API sur Railway | — | 4 sur 4 | Fin du prototype |
| PT-08 — Temps réel mesuré par récit | — | 100 % des récits mesurés | Chaque sprint |
| Affichage de l'accueil | — | < 2 secondes | Chaque sprint |

Métriques de la cible (CDC §2), mesurées après le lancement : points hebdomadaires à jour sur 90 % des projets
actifs ; alerte sous 1 jour ouvré après un dépassement de seuil ; écart prévu/facturé du mois < 5 %.

### 3.4 Critères de succès
- [ ] **Lancer** : PT-01, PT-02, PT-04 et PT-05 positifs ; décisions du CDC §1 prises, puis lot 1.
- [ ] **Ajuster** : PT-01 ou PT-02 partiel, usages positifs ; compléter par saisie ou fichier, puis nouveau test.
- [ ] **Arrêter** : PT-04 ou PT-05 négatif après une correction ; garder le reporting actuel.
- [ ] Les quatre écrans passent par l'API (PT-06) et les droits sont vérifiés côté serveur.
- [ ] Toutes les règles de calcul utilisées et tous les droits sont couverts par des tests.

PT-03, PT-06 et PT-07 ne bloquent pas la décision : une solution de remplacement existe pour chacun.

---

## 4. Target Users

Détail complet, scénarios et matrice : [`personas.md`](personas.md).

### 4.1 Personas principaux

#### Persona 1 : P-001 — Chef de projet (CP)
- **Rôle** : pilote un ou plusieurs projets au forfait ou en centre de services ; profil simulé n° 1 du prototype.
- **Données démographiques** : ingénieur ou ancien développeur, 5 à 15 ans d'expérience, 2 à 4 projets.
- **Objectifs** : savoir si ses projets dérivent ; facturer à temps ; réduire le temps de reporting.
- **Frustrations** : double saisie ; chiffres Everwin difficiles à lire ; arbitrages perdus dans les e-mails.
- **Aisance technique** : Élevée

#### Persona 2 : P-002 — Directeur de La Fabrique, directeur de projet (DP)
- **Rôle** : dirige l'entité, porte aujourd'hui le rôle de DP sur tous les projets ; profil simulé n° 2.
- **Données démographiques** : manager expérimenté, responsable de la marge et du staffing de ≈ 30 personnes.
- **Objectifs** : repérer en une minute les projets à traiter ; décider vite ; anticiper la charge à 4 semaines.
- **Frustrations** : reportings homogènes qui masquent les urgences ; consolidation manuelle ; alertes trop nombreuses.
- **Aisance technique** : Moyenne

### 4.2 Personas secondaires
- **P-003 — Finance** : valide les formules du CDC §10 et le coût journalier par profil ; n'utilise pas le prototype (lot 3).
- **P-004 — Administrateur** : gère connecteurs, correspondances et comptes, sans voir les données financières ou RH ; écran d'administration hors prototype (lot 1).

### 4.3 Parcours utilisateur (prototype)

```
[Connexion simulée] → [Accueil du profil] → [Alerte expliquée] → [Fiche projet] → [Point hebdomadaire] → [Arbitrage / note]
        ↓                    ↓                    ↓                   ↓                  ↓                      ↓
   choix CP ou DP     alertes, actions,     règle, valeur,      vendu, consommé,    prérempli, cotations,   DP notifié,
                      chiffres clés         seuil, action       RAF, marge, staffing  confiance             fil CP/DP
```

---

## 5. Exigences fonctionnelles

Vue d'ensemble des epics pressentis (user stories détaillées produites par `/bear-workflow:plan --only=backlog`) :

| Epic pressenti | Exigences |
|----------------|-----------|
| EPIC Socle et import (walking skeleton) | FR-019 à FR-022 |
| EPIC Fiche et liste des projets | FR-001 à FR-006 |
| EPIC Point hebdomadaire et notes | FR-007 à FR-011 |
| EPIC Accueils et alertes | FR-012 à FR-018 |
| EPIC Design system | FR-023, FR-024 |
| EPIC IA et connecteur Float (non bloquant) | FR-030 à FR-032 |

Les critères d'acceptation (acceptance criteria) ci-dessous sont mesurables et testables ; ils reprennent ceux du CDC.

### 5.1 Indispensables (P0) — prototype

| ID | Réf. CDC | Exigence | User story | Critères d'acceptation |
|----|----------|-------------|------------|---------------------|
| FR-001 | PRJ-01 | Lister mes projets avec santé, dérive, facturation et prochain jalon | En tant que P-001, je veux la liste de mes projets afin de voir lesquels dérivent | Given un CP avec 3 projets sur 12, When il ouvre la liste, Then il voit ses 3 projets seulement, triables par dérive |
| FR-002 | PRJ-02 | Afficher vendu, consommé, reste à faire et atterrissage, en jours et en euros | En tant que P-001, je veux ces 4 valeurs afin de connaître l'atterrissage | Given un import de temps, When la fiche s'affiche, Then le consommé égale la somme importée sur la même période ; atterrissage = consommé + RAF |
| FR-003 | PRJ-03 | Saisir le reste à faire par lot ou par profil | En tant que P-001, je veux actualiser le RAF afin que l'atterrissage soit juste | Given un lot, When le CP saisit un RAF, Then la valeur est historisée avec auteur et date et l'atterrissage est recalculé |
| FR-004 | PRJ-04 | Comparer marge vendue et marge à terminaison | En tant que P-002, je veux les deux marges afin de mesurer la marge perdue | Given un projet, When on ouvre le détail d'une marge, Then la formule du CDC §10 et ses termes sont affichés |
| FR-005 | PRJ-05 | Suivre l'échéancier : prévu, à facturer, facturé, encaissé | En tant que P-001, je veux l'échéancier afin de facturer à temps | Given une échéance dépassée non facturée, When le statut est recalculé, Then une alerte est créée (orange à 5 jours, rouge à 15) |
| FR-006 | PRJ-08 | Afficher le staffing prévu à 8 semaines, par personne et par profil | En tant que P-001, je veux le staffing à venir afin de repérer un trou | Given des affectations importées, When la fiche s'affiche, Then fermes et provisoires sont distinguées par un libellé, pas seulement une couleur |
| FR-007 | PRJ-11 | Remplir un point hebdomadaire prérempli par les données importées | En tant que P-001, je veux un point prérempli afin d'y passer moins de 10 minutes | Given un point de la semaine précédente, When le CP ouvre le nouveau point, Then les valeurs précédentes et importées sont reprises |
| FR-008 | PRJ-12 | Coter délais, périmètre et qualité, budget, relation client, avec tendance | En tant que P-001, je veux coter mon projet afin de signaler sa santé | Given un axe rouge, When le CP met un statut global plus favorable, Then une justification écrite est exigée ; un seuil critique franchi impose le rouge même justifié |
| FR-009 | PRJ-13 | Indiquer la confiance dans le prochain jalon, de 1 à 5 | En tant que P-001, je veux indiquer ma confiance afin d'alerter tôt | Given une date de jalon modifiée, When le point est enregistré, Then la dérive de date depuis la semaine précédente est calculée |
| FR-010 | PRJ-16 | Tenir un fil de notes CP / DP, avec décisions et actions | En tant que P-001 ou P-002, je veux un fil partagé afin de garder les décisions | Given une note, When elle est enregistrée, Then elle est datée, attribuée, classée par type et retrouvée par recherche |
| FR-011 | PRJ-17 | Demander un arbitrage | En tant que P-001, je veux demander un arbitrage afin d'obtenir une décision datée | Given une demande sans cause, options ou échéance, When le CP la soumet, Then elle est refusée ; sinon le DP est notifié et la demande reste ouverte jusqu'à sa réponse |
| FR-012 | ACC-01 | Ouvrir la page d'accueil du profil dès la connexion | En tant que P-001 ou P-002, je veux arriver sur mon accueil afin de voir d'abord les alertes | Given un profil, When il se connecte, Then l'accueil s'affiche en < 2 s avec les alertes visibles sans défilement à 1 440 px |
| FR-013 | ACC-03 | Classer les alertes par gravité, puis par ancienneté | En tant que P-002, je veux les alertes classées afin de traiter l'essentiel | Given 8 alertes, When l'accueil s'affiche, Then 5 au plus sont visibles, triées, avec un lien vers la liste complète |
| FR-014 | ACC-04 | Expliquer chaque alerte | En tant que P-001, je veux comprendre une alerte afin d'agir | Given une alerte, When on l'ouvre, Then la règle, la valeur, le seuil et le lien vers l'action sont affichés |
| FR-015 | ACC-09 | Présenter au directeur chaque projet critique comme une décision à prendre | En tant que P-002, je veux une décision par projet critique afin d'agir sans ouvrir le projet | Given 3 projets critiques sur 12, When l'accueil DP s'affiche, Then chiffres, cause, options et échéance sont visibles ; un projet sous contrôle n'apparaît pas |
| FR-016 | ACC-10 | Passer un projet en rouge dès qu'un seuil critique est franchi | En tant que P-002, je veux un rouge automatique afin de ne rien manquer | Given un consommé > budget révisé, When un import ou une saisie a lieu, Then le projet passe rouge, remonte avec « Aucune analyse du chef de projet » et aucune saisie ne masque ce rouge |
| FR-017 | ACC-11 | Montrer l'activité des 4 semaines suivantes et les alertes de staffing | En tant que P-002, je veux l'activité à 4 semaines afin d'anticiper l'intercontrat | Given les affectations, When l'accueil DP s'affiche, Then par semaine : ferme, provisoire, congés, sans mission, taux d'intercontrat ; aucun motif d'absence |
| FR-018 | ACC-12 | Afficher les chiffres de pilotage de la BU | En tant que P-002, je veux les chiffres BU afin de suivre l'entité | Given le jeu fictif, When l'accueil DP s'affiche, Then TACE, intercontrat, congés, CA produit, marge, TJM réalisé, carnet et facturation du mois sont affichés avec leur cible quand elle existe |
| FR-019 | API-02 | Deux profils simulés (CP, directeur) avec leurs droits, identiques dans l'interface et l'API | En tant que P-001, je veux ne voir que mes projets afin de respecter les droits | Given le profil CP, When il appelle l'API ou l'écran d'un projet qui n'est pas le sien, Then l'accès est refusé (403) dans les deux cas |
| FR-020 | INT-01 | Relier les identifiants d'une personne, d'un client et d'un projet entre outils | En tant que P-004, je veux une table de correspondance afin de relier les sources | Given un import contenant un identifiant inconnu, When l'import est contrôlé, Then l'élément non relié est signalé comme anomalie |
| FR-021 | INT-04 | Rejouer un import sans créer de doublon | En tant que P-004, je veux rejouer un import afin de corriger une erreur | Given un import déjà chargé, When il est rejoué à l'identique, Then le résultat est identique, sans doublon |
| FR-022 | INT-05 | Alimenter les données par fichier CSV avec le même contrôle qu'une API | En tant que P-004, je veux importer un CSV afin de démarrer sans API | Given un CSV au format commun, When il est importé, Then il suit le même contrôle et donne le même résultat qu'un connecteur |
| FR-023 | DES-01, DES-02 | Thème clair par défaut, thème sombre au choix, conservé | En tant que P-001, je veux choisir mon thème afin de travailler confortablement | Given un système en mode sombre, When l'application s'ouvre la première fois, Then elle est claire ; un choix sombre est conservé d'une session à l'autre |
| FR-024 | DES-03, DES-04 | Graphiques clairs par défaut, palette propre à chaque thème | En tant que P-002, je veux des graphiques lisibles afin de lire les tendances | Given le thème sombre, When un graphique s'affiche, Then il est clair par défaut ; une option le passe en sombre ; contraste ≥ 3:1 tracé/fond dans les deux thèmes |

### 5.2 Souhaitables (P1) — prototype, non bloquant

| ID | Réf. CDC | Exigence | User story | Critères d'acceptation |
|----|----------|-------------|------------|---------------------|
| FR-030 | IA-01, PT-07 | Proposer une synthèse du point hebdomadaire | En tant que P-001, je veux une proposition de synthèse afin de gagner du temps | Given un point rempli, When le CP demande la synthèse, Then une proposition s'affiche, distinguée d'une donnée établie ; rien n'est publié sans validation du CP ; fonction coupable |
| FR-031 | INT-02 | Indiquer la fraîcheur des données | En tant que P-001, je veux la date du dernier import afin de juger les chiffres | Given un import, When un écran s'affiche, Then la date du dernier import de chaque source utilisée est visible |
| FR-032 | PT-03, SEC-05 | Connecteur Float en lecture seule (test à part, sur échantillon autorisé) | En tant que P-004, je veux un connecteur qui ne peut pas écrire afin de protéger Float | Given le connecteur, When une méthode autre que GET est tentée, Then elle est bloquée avant l'envoi et un test automatisé le prouve |

### 5.3 Optionnelles (P2) — lot 1, après la décision de lancer

Listées pour garder des identifiants stables ; pas de user story avant la décision (CDC §15).

| ID | Réf. CDC | Exigence | User story | Critères d'acceptation |
|----|----------|-------------|------------|---------------------|
| FR-040 | PRJ-06 | Détailler les temps par personne, profil, lot et semaine | En tant que P-001, je veux le détail des temps afin d'expliquer le consommé | Temps non saisis ou non validés signalés |
| FR-041 | PRJ-07 | Gérer les avenants | En tant que P-001, je veux saisir un avenant afin de réviser le budget | Budget initial visible à côté du révisé |
| FR-042 | PRJ-09 | Confronter staffing prévu et reste à faire | En tant que P-001, je veux l'écart afin de prévoir la date de fin | Écart en jours et date de fin résultante affichés |
| FR-043 | PRJ-10 | Déclarer un besoin ou une baisse de charge | En tant que P-001, je veux déclarer un besoin afin d'alerter le staffing | Profil, ETP, date et certitude obligatoires |
| FR-044 | PRJ-14 | Pouls d'équipe | En tant que P-001, je veux renseigner le pouls afin de suivre le climat | Réponses au niveau de l'équipe, jamais nominatives |
| FR-045 | PRJ-15 | Suivre au plus 3 risques majeurs | En tant que P-001, je veux suivre mes risques afin de les traiter | Action échue remontée en tête du point suivant |
| FR-046 | PRJ-18 | État GitLab : pipelines, déploiements, vulnérabilités | En tant que P-002, je veux l'état technique afin de repérer un risque qualité | Agrégé par projet, aucune mesure par développeur |
| FR-047 | PRJ-19 | Signaler un projet sans dépôt accessible | En tant que P-002, je veux le savoir afin de ne pas conclure à tort | Cas du dépôt chez le client prévu |
| FR-048 | ACC-02 | Changer de vue en cas de rôles cumulés | En tant que P-002, je veux changer de vue afin de passer de DP à directeur | Dernier choix conservé |
| FR-049 | ACC-05 | Accuser réception d'une alerte ou la reporter | En tant que P-001, je veux reporter une alerte afin de la traiter plus tard | Report daté ; l'alerte revient si la situation s'aggrave |
| FR-050 | ACC-06 | Page utile quand rien n'est en alerte | En tant que P-001, je veux voir mes échéances afin de rester informé | Prochaines échéances et date du dernier contrôle |
| FR-051 | ACC-07 | Résumé par e-mail | En tant que P-002, je veux un résumé afin de ne pas ouvrir l'outil chaque jour | Un message par jour au plus, désactivable |
| FR-052 | ACC-08 | Surveiller le mécanisme d'alerte | En tant que P-004, je veux être prévenu afin de garantir les alertes | Alerte si aucun contrôle depuis 24 h |
| FR-053 | IA-02 | Signaler une dérive naissante | En tant que P-002, je veux un signal précoce afin d'agir tôt | Moins de 30 % de fausses alertes, sinon retrait |
| FR-054 | IA-03 | Préparer le point CP / DP | En tant que P-002, je veux une préparation afin de gagner du temps | Chaque élément renvoie à sa note |
| FR-055 | INT-03 | Fonctionner si une source est indisponible | En tant que P-001, je veux la dernière valeur afin de continuer à travailler | Dernière valeur connue, avec avertissement |
| FR-056 | INT-06 | Afficher les écarts entre sources | En tant que P-004, je veux voir les écarts afin de les corriger | Exemple : planifié dans Float sans temps saisi |
| FR-057 | DAS-01 | Accueil du directeur construit à partir des dashboards | En tant que P-002, je veux des chiffres identiques afin de leur faire confiance | Chaque chiffre identique dans son dashboard |
| FR-058 | DAS-02 | Dashboard Projets | En tant que P-002, je veux le dashboard projets afin d'analyser les dérives | Santé, dérive, marge selon la dérive, liste |
| FR-059 | DAS-05 | Filtrer chaque dashboard | En tant que P-002, je veux filtrer afin de comparer | Totaux et graphiques suivent le filtre |
| FR-060 | DES-05 | Exporter et imprimer en clair | En tant que P-002, je veux imprimer afin de préparer un point | Même rendu quel que soit le thème |

---

## 6. Exigences non fonctionnelles

### 6.1 Performance
| ID | Métrique | Exigence | Réf. |
|----|--------|-------------|------|
| NFR-001 | Affichage de l'accueil et des écrans du prototype | < 2 secondes pour 95 % des requêtes | ACC-01, CDC §13 |
| NFR-002 | Temps de réponse de l'API | < 200 ms (p95) sur le jeu fictif | DoD bear-craft |
| NFR-003 | Volume de conception du modèle | 50 collaborateurs, 100 projets, 5 ans d'historique (le prototype charge 12 projets, 25 personnes, 6 mois) | CDC §13 |
| NFR-004 | Imports | Exécutés hors des requêtes utilisateurs (Messenger, Scheduler) | CDC §13 |

### 6.2 Sécurité
- [ ] **NFR-010** Authentification : deux profils simulés au prototype ; interface prête pour la connexion d'entreprise avec double authentification (SEC-01, lot 1).
- [ ] **NFR-011** Autorisation : refus par défaut ; mêmes droits à l'écran, dans l'API, les exports et les totaux ; vérifiés côté serveur (CDC §3, API-02).
- [ ] **NFR-012** Un total qui permettrait de déduire le coût d'une seule personne est masqué ; le CP ne voit jamais le coût d'une personne (CDC §3, D5).
- [ ] **NFR-013** Données fictives uniquement en développement, démonstration et IA ; aucune donnée réelle de Conserto dans le dépôt (SEC-08).
- [ ] **NFR-014** Chiffrement en transit ; secrets hors du code (SEC-04).
- [ ] **NFR-015** Analyse des dépendances et de l'image à chaque livraison (SEC-06).
- [ ] **NFR-016** Garde-fous IA pour FR-030 : aucun chiffre ne vient du modèle (IAG-01) ; suggestion sourcée et distinguée (IAG-02) ; noms remplacés par des codes avant envoi (IAG-04) ; appel journalisé avec plafond (IAG-05) ; fonction coupable (IAG-06) ; point d'accès unique (IAG-08).
- [ ] Conformité : RGPD ; périmètre ISO 27001 de Conserto pour toute donnée réelle (hors prototype).

### 6.3 Scalabilité et maintenabilité
- **NFR-020** Une seule formule par indicateur (CDC §10), commune à tous les écrans, couverte par des tests.
- **NFR-021** Chaque valeur saisie est historisée avec auteur et date.
- **NFR-022** Application unique découpée en modules (ADR-01) ; image Docker unique de la recette à la production ; migrations versionnées.
- **NFR-023** Qualité : PHPStan niveau max, PER-CS 3.0, couverture ≥ 80 %, toutes les règles de calcul et tous les droits testés, CI verte.
- **NFR-024** Pile : PHP 8.6, Symfony 8.2, FrankenPHP, API Platform, PostgreSQL (aussi file et cache), déployée sur Railway (PT-06).
- **NFR-025** Toute fonction de l'écran existe dans l'API ; contrat OpenAPI publié à chaque livraison (API-01, API-03).

### 6.4 Accessibilité (WCAG)
- [ ] **NFR-030** Conformité WCAG 2.2 niveau AA.
- [ ] **NFR-031** La couleur n'est jamais le seul signal : un statut a un libellé ou une forme ; le rose n'indique jamais une alerte.
- [ ] **NFR-032** Tout graphique donne accès à ses données sous forme de tableau.
- [ ] **NFR-033** Un écran répond à une question principale, visible sans défilement à 1 440 px ; point hebdomadaire et notes utilisables sur mobile.
- [ ] Navigation au clavier et compatibilité avec les lecteurs d'écran.

### 6.5 Internationalisation
- [ ] **NFR-040** Interface en français uniquement ; dates, nombres et montants au format français (€).
- [ ] Prise en charge RTL : Non.

---

## 7. Scope & Constraints

### 7.1 Dans le périmètre (in scope)
- Accueil du chef de projet et du directeur (FR-012 à FR-018).
- Fiche projet et liste des projets (FR-001 à FR-006).
- Point hebdomadaire et notes (FR-007 à FR-011).
- Deux profils simulés et leurs droits (FR-019).
- Import par fichier, correspondance, rejeu (FR-020 à FR-022).
- Design system, thèmes clair et sombre (FR-023, FR-024).
- Non bloquant : synthèse IA, fraîcheur, connecteur Float lecture seule (FR-030 à FR-032).

### 7.2 Hors périmètre (out of scope)
- Accueils finance et administrateur, e-mails, avenants, données GitLab à l'écran, pouls d'équipe.
- Matrice santé et marge, comparaisons, dashboards Staffing et Finance (maquettés seulement).
- Connexion d'entreprise, délégations, imports automatiques, SharePoint, Salesforce.
- Budget et RH (non prototypés). Tests de charge, sauvegardes, supervision, hébergement de production.
- Hors produit (CDC §2) : saisie des temps, congés, paie, émission des factures, planification quotidienne, tickets.

### 7.3 Contraintes
Détail : [`analysis/constraints.md`](analysis/constraints.md).

| Type | Contrainte | Impact |
|------|------------|--------|
| Technique | Pas d'extension redis/apcu (non publiées pour PHP 8.6) ; PostgreSQL pour file et cache (CT-03) | Moins de composants ; cache PDO ou fichier |
| Technique | Everwin sans API publique documentée (CD-01) | L'import CSV (FR-022) est la voie nominale |
| Technique | Lecture seule sur toutes les sources (CT-05) | Aucun appel d'écriture ; FR-032 testé |
| Métier | Prototype développé à titre personnel, transmis en totalité si concluant (D2) | Aucun code d'un autre projet ; documentation complète |
| Métier | Aucun écran sans maquette validée (CB-05) | Les 4 écrans suivent `design/maquettes/` |
| Réglementaire | Données fictives uniquement (SEC-08) ; Railway stocke les journaux aux États-Unis (CR-11) | Jeu fictif riche ; aucune donnée réelle déployée |
| Ressources | Une seule personne, temps disponible par semaine inconnu (CRS-01, CRS-02) | Pas de date fixée ; mesure du temps par récit |
| Calendrier | Symfony 8.2 maintenu jusqu'à fin juillet 2027 (CT-02) | Montée 8.3 à prévoir au lot 1 |

### 7.4 Assumptions
Hypothèses à valider par le prototype (assumptions) :
- **H-01 (PT-01)** : un export Everwin suffit à retrouver le consommé et à calculer dérive et marge ; les manques sont saisissables.
- **H-02 (PT-02)** : au moins 90 % des lignes se relient entre Everwin, Float et GitLab sur 3 projets.
- **H-03 (PT-03)** : Float se lit sans risque d'écriture, le connecteur bloquant tout appel autre que GET.
- **H-04 (PT-04)** : le préremplissage ramène le point hebdomadaire sous 10 minutes au second essai.
- **H-05 (PT-05)** : l'accueil fait trouver les 3 projets en difficulté en moins d'une minute.
- **H-06 (PT-06)** : la pile tient sur Railway sans extension bloquante.
- **H-07 (PT-07)** : au moins 7 synthèses IA sur 10 sont gardées avec des retouches mineures.
- **H-08 (PT-08)** : le temps mesuré par récit permet d'estimer le lot 1.
- **H-09** : les formules du CDC §10 et les seuils proposés sont repris tels quels pour le prototype, sous réserve de validation par la finance.
- **H-10** : le jeu fictif (12 projets, 25 personnes, 6 mois) contient des cas sains, en dérive, incomplets et incohérents, dont 3 projets en difficulté.

### 7.5 Dépendances
| Dépendance | Type | Responsable | Statut |
|------------|------|-------|--------|
| D1 — Mandat et accès aux données internes | Interne | Direction | Validé |
| D2 — Propriété du code, dépôt et CI | Interne | Direction | Proposé — bloquant pour la CI |
| D3 — Hébergement (Railway pour le fictif) | Interne | Responsable sécurité | Proposé |
| D5 — Données financières visibles par le CP | Interne | Direction, finance | Proposé — règle des profils simulés |
| D6 — Journée de référence Float/Everwin | Interne | Finance | À trancher — jeu fictif à aligner |
| D8 — Fournisseur d'IA | Interne | Direction, sécurité | À trancher — non bloquant (fictif) |
| Export réel Everwin sur 3 projets (PT-01) | Externe | Finance / Everwin | À obtenir |
| Liste des projets actifs avec identifiants par outil (PT-02) | Interne | Direction | À obtenir |
| Jeton Float créé par le propriétaire du compte (PT-03) | Externe | Propriétaire Float | À obtenir |
| Compatibilité API Platform 5 × PHP 8.6 (PT-06) | Externe | API Platform | À vérifier |

---

## 8. Calendrier et jalons

### 8.1 Calendrier général

Aucune date n'est fixée : elle dépend du temps disponible (non chiffré) et du résultat du test des données (CDC §16).
Sprints de 2 semaines ; l'ordre ci-dessous est relatif.

```
Phase 1 : PRD et conception (tech spec, ADR-01..04)   ████░░░░░░░░
Phase 2 : Sprint 1 — walking skeleton (import → fiche) ░░░░████░░░░
Phase 3 : Sprints 2..n — écrans du prototype           ░░░░░░░░████
Phase 4 : Tests utilisateurs PT-04, PT-05, PT-07       ░░░░░░░░░░██
Phase 5 : Décision lancer / ajuster / arrêter          ░░░░░░░░░░░█
En parallèle, hors application : tests PT-01 à PT-03 sur extraits autorisés
```

### 8.2 Jalons

| Jalon | Description | Date cible | Responsable |
|-----------|-------------|-------------|-------|
| M1 | PRD approuvé, seuils PT-01..PT-08 validés | À fixer | Product Owner |
| M2 | Spécification technique et ADR-01..04 terminés | À fixer | Tech Lead |
| M3 | Walking skeleton déployé sur Railway (PT-06) | À fixer | Développement |
| M4 | Prototype complet en données fictives | À fixer | Développement |
| M5 | Tests utilisateurs et décision de fin de prototype | À fixer | Direction |

---

## 9. Risks & Mitigations

Registre complet : [`analysis/risks-opportunities.md`](analysis/risks-opportunities.md).

| ID | Risque | Impact | Probabilité | Stratégie de mitigation | Responsable |
|----|------|--------|-------------|---------------------|-------|
| R-02 | Données Everwin insuffisantes pour une marge au forfait | Fort | Forte | Test PT-01 sur 3 projets ; coûts par profil saisis dans l'application | Product Owner |
| R-03 | Projets et personnes nommés différemment selon l'outil | Fort | Forte | Table de correspondance et anomalies (FR-020) | Développement |
| R-04 | Les CP y voient une double saisie | Fort | Moyenne | Préremplissage (FR-007), cible 10 minutes | Product Owner |
| R-06 | Périmètre trop large pour une personne seule | Fort | Forte | Prototype limité à 4 écrans ; P2 après décision | Product Owner |
| R-11 | Alertes trop nombreuses, donc ignorées | Moyen | Forte | 5 alertes au plus (FR-013), seuils ajustables | Product Owner |
| R-12 | Everwin sans API exploitable | Fort | Forte | Import CSV voie nominale (FR-022), format commun (ADR-04) | Tech Lead |
| R-13 | Écriture involontaire dans Float | Fort | Moyenne | Connecteur GET seul, test automatisé (FR-032) | Tech Lead |
| R-14 | Dépendance incompatible avec PHP 8.6 | Moyen | Moyenne | CI sur 8.6, repli image php8.5 documenté | Tech Lead |
| R-17 | Droits qui fuient par les totaux ou l'API | Très fort | Moyenne | Contrôle unique des droits, tests UI et API (FR-019, NFR-011, NFR-012) | Tech Lead |
| R-18 | Formules non validées par la finance | Fort | Moyenne | Formules isolées et testées (NFR-020) ; validation avant lot 1 | Finance |
| R-19 | Temps disponible inconnu | Moyen | Forte | Mesure du temps réel par récit (PT-08) | Product Owner |

---

## 10. Traçabilité des exigences

### 10.1 Identifiants des exigences

| ID FR | Exigence (réf. CDC) | Priorité | Stories | Statut |
|-------|-------------|----------|---------|--------|
| FR-001 | Liste de mes projets (PRJ-01) | P0 | À créer | Brouillon |
| FR-002 | Vendu, consommé, RAF, atterrissage (PRJ-02) | P0 | À créer | Brouillon |
| FR-003 | Saisie du reste à faire (PRJ-03) | P0 | À créer | Brouillon |
| FR-004 | Marge vendue et à terminaison (PRJ-04) | P0 | À créer | Brouillon |
| FR-005 | Échéancier et alerte de facturation (PRJ-05) | P0 | À créer | Brouillon |
| FR-006 | Staffing à 8 semaines (PRJ-08) | P0 | À créer | Brouillon |
| FR-007 | Point hebdomadaire prérempli (PRJ-11) | P0 | À créer | Brouillon |
| FR-008 | Cotations et statut global (PRJ-12) | P0 | À créer | Brouillon |
| FR-009 | Confiance dans le prochain jalon (PRJ-13) | P0 | À créer | Brouillon |
| FR-010 | Fil de notes CP / DP (PRJ-16) | P0 | À créer | Brouillon |
| FR-011 | Demande d'arbitrage (PRJ-17) | P0 | À créer | Brouillon |
| FR-012 | Accueil du profil (ACC-01) | P0 | À créer | Brouillon |
| FR-013 | Classement des alertes (ACC-03) | P0 | À créer | Brouillon |
| FR-014 | Explication des alertes (ACC-04) | P0 | À créer | Brouillon |
| FR-015 | Projet critique présenté comme décision (ACC-09) | P0 | À créer | Brouillon |
| FR-016 | Rouge automatique (ACC-10) | P0 | À créer | Brouillon |
| FR-017 | Activité à 4 semaines (ACC-11) | P0 | À créer | Brouillon |
| FR-018 | Chiffres de la BU (ACC-12) | P0 | À créer | Brouillon |
| FR-019 | Profils simulés et droits (API-02) | P0 | À créer | Brouillon |
| FR-020 | Correspondance des identifiants (INT-01) | P0 | À créer | Brouillon |
| FR-021 | Import rejouable (INT-04) | P0 | À créer | Brouillon |
| FR-022 | Import CSV (INT-05) | P0 | À créer | Brouillon |
| FR-023 | Thèmes clair et sombre (DES-01, DES-02) | P0 | À créer | Brouillon |
| FR-024 | Graphiques et palettes (DES-03, DES-04) | P0 | À créer | Brouillon |
| FR-030 | Synthèse IA du point hebdomadaire (IA-01) | P1 | À créer | Brouillon |
| FR-031 | Fraîcheur des données (INT-02) | P1 | À créer | Brouillon |
| FR-032 | Connecteur Float lecture seule (PT-03, SEC-05) | P1 | À créer | Brouillon |
| FR-040 à FR-060 | Exigences du lot 1 (section 5.3) | P2 | Après décision | Brouillon |

### 10.2 Synthèse de la couverture

| Métrique | Nombre | Pourcentage |
|--------|-------|------------|
| Exigences au total | 48 (24 P0, 3 P1, 21 P2) | 100 % |
| Couvertes par des stories | 0 | 0 % |
| Couvertes par du code | 0 | 0 % |
| Couvertes par des tests | 0 | 0 % |

> Lancez `/bear-project:trace --gaps` pour générer un rapport de couverture à jour.
> Lancez `/bear-project:trace` pour voir la matrice de traçabilité bidirectionnelle complète.

---

## 11. Parties prenantes et approbation

### 11.1 Parties prenantes

| Nom | Rôle | Responsabilité |
|------|------|----------------|
| Thibaut Monier | Product Owner, développeur | Rédaction, réalisation, validation du prototype |
| Directeur de La Fabrique | Utilisateur clé (P-002), sponsor | Recette, décision de fin de prototype |
| Deux chefs de projet volontaires | Utilisateurs (P-001) | Tests PT-04 |
| Finance | Experte des formules | Validation du CDC §10 |
| Responsable sécurité | Hébergement, IA | Décisions D3, D8 |

### 11.2 Signatures d'approbation

| Rôle | Nom | Date | Signature |
|------|------|------|-----------|
| Product Owner | | | |
| Sponsor (direction) | | | |

---

## 12. Annexes

### 12.1 Glossaire
| Terme | Définition |
|------|------------|
| CP | Chef de projet |
| DP | Directeur de projet, rôle attribué projet par projet (porté aujourd'hui par le directeur de La Fabrique) |
| RAF | Reste à faire, en jours, par lot ou par profil |
| Atterrissage | Consommé + reste à faire |
| Dérive | Atterrissage − budget révisé |
| Marge vendue | (Montant du contrat − coût prévu) ÷ montant du contrat |
| Marge à terminaison | (Montant − coût du consommé − coût du RAF − achats) ÷ montant |
| TACE | Taux d'activité congés exclus : jours facturables ÷ jours ouvrés hors congés |
| Intercontrat | Jours sans affectation ÷ jours ouvrés hors congés, personnes facturables |
| Carnet de commandes | Σ montant du contrat × (1 − avancement) |
| BU | L'entité La Fabrique |
| Point hebdomadaire | Revue de la semaine d'un projet par son CP : cotations, confiance, notes |
| Walking skeleton | Premier sprint livrant un flux complet de bout en bout (import → API → écran) |

### 12.2 Références
- Cahier des charges : `Cahier des charges — Pilotage de La Fabrique/Cahier des charges — Pilotage de La Fabrique.md`
- Analyse : [`analysis/research-summary.md`](analysis/research-summary.md), [`analysis/constraints.md`](analysis/constraints.md), [`analysis/risks-opportunities.md`](analysis/risks-opportunities.md), [`analysis/technical-options.md`](analysis/technical-options.md)
- Personas : [`personas.md`](personas.md)
- Maquettes v0 : `design/maquettes/` ; thème : `design/theme.css`

### 12.3 Historique des révisions
| Version | Date | Auteur | Modifications |
|---------|------|--------|---------|
| 0.1 | 2026-12-28 | Thibaut Monier | Première version, périmètre du prototype |
