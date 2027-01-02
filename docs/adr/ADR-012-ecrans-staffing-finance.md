# ADR-012 — Écrans Staffing et Finance : formules, seuils et périmètre

- **Statut** : Accepté
- **Date** : 2026-12-31
- **Références** : CDC §10, FR-017, FR-018, FR-043, FR-057, FR-058, FR-042, US-046, US-047, US-048, US-057, US-059, US-061, ADR-003 (formules uniques et isolées), ADR-008 (table `seuil` historisée), ADR-009 (chiffres de la BU)

## Contexte

Le sprint 7 ajoute deux écrans du directeur, « Staffing et ressources » (US-046) et « Finance » (US-048), et la déclaration d'un besoin par le chef de projet (US-047).
Les maquettes `dashboard-staffing-sprint7.html` et `dashboard-finance-sprint7.html` (versions épurées, validées par le PO) fixent les chiffres à afficher.
La finance n'a pas validé les formules ni les seuils : ils restent isolés, testés et modifiables sans redéploiement (ADR-003).

## Décision

**Semaine et horizon** : une semaine se désigne par son lundi (comme `affectation.semaine` et `absence.semaine`), fuseau Europe/Paris. L'horizon (12 semaines par défaut, 4 semaines, 6 mois, 12 mois)
démarre à la semaine suivant la semaine courante ; un horizon hors de cette liste est refusé (422). Les graphiques et tableaux « de S4 à S7 » de la maquette sont ceux des quatre premières semaines de l'horizon.

### Staffing et ressources

| Chiffre | Formule | Source | Seuil |
|---|---|---|---|
| Capacité de la semaine (`CapaciteSemaine`) | Σ personnes facturables de `capacite_hebdo_jours` − jours d'absence de la semaine (plancher 0) | `collaborateur`, `absence` | — |
| Charge ferme / provisoire (`ChargeSemaine`) | Σ `affectation.jours` de la semaine, par `affectation.nature` | `affectation` | — |
| Écart du graphique | capacité − (charge ferme + provisoire), en personnes-équivalent (jours ÷ 5, arrondi à l'entier) ; positif = activité manquante | idem | — |
| Taux d'occupation d'une personne (`TauxOccupation`) | jours affectés (ferme + provisoire) ÷ capacité nette de la personne (capacité hebdo − absences), en % ; `null` si la capacité nette est nulle (congés) | `affectation`, `absence` | — |
| Statut d'occupation (`StatutOccupation`) | **libre** : aucune affectation sur la semaine ; **sous-chargé** : taux > 0 et < 80 % ; **normal** : de 80 % à 100 % inclus ; **surchargé** : > 100 % ; **congés** : capacité nette nulle | idem | `occupation_sous_charge` = 80 %, `occupation_surcharge` = 100 % |
| Personnes à traiter | personnes libres, sous-chargées ou surchargées au moins une semaine des six premières de l'horizon, triées libres d'abord puis par taux décroissant ; les congés s'affichent « Congés » sans motif (confidentialité) | idem | — |
| Intercontrat | formule de l'ADR-009 (max(0, disponible − jours affectés) ÷ disponible), moyennée sur les quatre premières semaines | `affectation` | seuils `seuil_intercontrat` (orange 10 %, rouge 15 %) |
| TACE | formule de l'ADR-009 sur le dernier mois clos de la maquette (« Décembre ») | `temps` | cible `tace_cible` (85 %) |
| En congés | nombre de personnes ayant au moins un jour d'absence, minimum et maximum par semaine des quatre premières | `absence` | — |
| Jours libres d'un profil | Σ sur les quatre premières semaines de max(0, capacité nette − jours affectés) des personnes du profil (`collaborateur.profil_code`) | idem | — |
| Besoin d'un profil | Σ sur les quatre premières semaines des besoins déclarés du profil (jours par semaine × semaines couvertes) | `besoin` | — |
| Écart d'un profil | jours libres − besoin ; positif « libres », négatif « manque » | idem | — |
| Besoin non couvert (`BesoinNonCouvert`) | par projet, profil et semaine : max(0, jours par semaine du besoin − (jours fermes + provisoires affectés au même projet sur des personnes du même profil)) ; somme sur les semaines du besoin comprises dans l'horizon | `besoin`, `affectation` | — |
| Titre du graphique (« Fin mars, il manquera de l'activité pour N personnes ») | écart de la dernière semaine, calculé sur l'activité ferme et provisoire seulement (sans affaires en vente) | idem | — |

Un besoin est couvert par les affectations fermes et provisoires du même profil sur le même projet, quelle que soit sa certitude ; il se lit « Couvert en provisoire » quand le provisoire est nécessaire pour atteindre le besoin (amendement de la livraison US-046/US-047 : la règle d'origine réservait les besoins fermes aux affectations fermes).
Valeur absente = `null`, jamais zéro : sans affectation importée, chaque bloc dit « Non disponible » avec la fraîcheur de la source ; sans besoin déclaré, la tuile dit « Aucun besoin déclaré ».

**Besoin (US-047)** : déclaré par le chef de projet, jamais déduit du reste à faire (FR-043, retenu par le PO). Profil de la liste des profils, de 0,5 à 5 jours par semaine par pas de 0,5,
date de début ≤ date de fin, certitude `ferme` ou `probable`. Une semaine compte si son lundi est entre le lundi de la semaine du début et le lundi de la semaine de la fin.

### Finance

| Chiffre | Formule | Source | Seuil |
|---|---|---|---|
| CA produit du mois | formule de l'ADR-009 (`CaProduit`) | `projet`, `lot`, `temps` | `ca_produit_min`, `ca_produit_max` |
| CA produit sur 12 mois | `CaProduit` pour chacun des 12 mois qui finissent au mois courant ; mois sans temps = `null` | idem | idem |
| Marge à terminaison | formule existante (`MargeATerminaison`) | `fait_quotidien_projet` | — |
| Marge vendue | formule existante (`MargeVendue`) | `projet` | — |
| Carnet de commandes | formule de l'ADR-009 (`CarnetCommandes`) | idem | — |
| Produit à facturer | Σ par projet de max(0, produit − facturé) | `echeance`, produit | — |
| Avance de facturation | Σ par projet de max(0, facturé − produit) | idem | — |
| Facturation en retard | échéances non facturées dont la date est passée (US-039) | `echeance` | `echeance_non_facturee` (orange 5 j, rouge 15 j) |
| Marge perdue d'un projet | (marge vendue − marge à terminaison) × contrat, en euros, seulement si la seconde est sous la première ; règle unique `MargePerduProjet` (domaine Statistiques), lue par l'accueil et par Finance ; absente si une marge manque | idem | — |
| Marge perdue (périmètres) | accueil : cumul des projets critiques ; Finance : total et liste (`projetsSousMarge`) de tous les projets du tableau sous leur marge vendue, triés par montant perdu décroissant | idem | — |

Marge à terminaison, marge vendue, marge perdue et coûts passent par `MasquageCouts` (US-008) : masqués, ils sortent sans chiffre et le motif prend leur place.

### Dashboard Projets (US-057, sprint 8)

Un projet est **actif** quand sa fin prévue n'est pas passée (`fin_prevue` nulle ou ≥ jour de lecture) ; le jour est celui de l'horloge en Europe/Paris. Le dashboard, son API (`GET /api/v1/bu/projets`) et l'accueil du directeur (US-059) lisent les mêmes projets actifs.

| Chiffre | Formule | Source | Seuil |
|---|---|---|---|
| Santé d'un projet (`Statut`) | santé calculée du dernier fait quotidien : rouge « Critique », orange « À surveiller », vert « Sous contrôle » ; jamais évaluée = « Non évaluée » (comptée à part, jamais verte par défaut) | `fait_quotidien_projet.sante_calculee` | — |
| Répartition par santé (`RepartitionSante`) | nombre de projets actifs par santé | idem | — |
| Atterrissage d'un projet | consommé + reste à faire (`Atterrissage`) ; `null` sans reste à faire saisi | `fait_quotidien_projet` | — |
| Vendu d'un projet | budget révisé (`projet.budget_jours_revise`) s'il existe, sinon Σ `lot.budget_jours` | `projet`, `lot` | — |
| Atterrissage total (`AtterrissageTotal`) | Σ atterrissages des projets dont l'atterrissage est calculable ; le vendu total ne somme que ces mêmes projets ; les autres sont comptés « sans reste à faire » | idem | — |
| Dérive d'un projet | atterrissage − vendu, en % du vendu (`Derive`) ; `null` sans budget ou sans reste à faire | idem | orange 5 %, rouge 10 % (`derive_budget`) |
| Dérive totale (`DeriveTotale`) | (Σ atterrissages − Σ vendus) ÷ Σ vendus des projets calculables, soit Σ atterrissages ÷ Σ vendus − 100 % ; `null` sans projet calculable | idem | idem |
| Seuil du graphique | trait vertical à la valeur rouge de `derive_budget` (10 %) lue dans `seuil` (historisée, `valide_depuis`) | `seuil` | modifiable sans redéploiement |
| Marge à terminaison agrégée | Σ des marges à terminaison en euros ÷ Σ des contrats, des projets où marge à terminaison et marge vendue sont calculables (`MargeATerminaison`) | `projet`, `temps`, `cout_profil` | — |
| Marge vendue agrégée | Σ des marges vendues en euros ÷ Σ des contrats des mêmes projets (`MargeVendue`) | idem | — |
| Point du nuage (`PointMargeDerive`) | abscisse = dérive du projet, ordonnée = sa marge à terminaison, un point par projet où les deux sont calculables | idem | zone de seuil : dérive rouge, marge sous la marge vendue agrégée |
| Tendance « 8 semaines » | atterrissage à la fin de chacune des sept dernières semaines puis aujourd'hui (`TendancesAtterrissageHandler`) | `fait_quotidien_projet` | — |
| Prochain jalon | premier jalon dont la date prévue est ≥ lundi de la semaine courante | `jalon` | — |

Marge à terminaison, marge vendue, marge finale par projet et point du nuage passent par `MasquageCouts` (US-008) : masqués, aucune marge ni euro ne sort (tuile, colonne, nuage, total et tri). Un tri par marge devient un tri par dérive. Écran et API appliquent le même masquage.
Le CA produit reste masqué pour l'administrateur (décision du PO, ci-dessus) ; ce dashboard n'en affiche pas.

**Filtres des dashboards (US-058)** : Projets = santé, type, client, chef de projet ; Staffing = horizon, profil + client, type ; Finance = période, client, type + chef de projet ; sans mémorisation, dans l'adresse ; « Site » hors périmètre (donnée absente). Un filtre inconnu est refusé (422 côté API, 404 côté écran). Le type se limite à `forfait` et `regie`, seuls connus de l'import.

### Staffing prévu et reste à faire (US-061)

Formules de la fiche projet, codées pures dans `Projet/Domain` (`EcartStaffing`, `FinResultante`), en centièmes de jour sur l'horizon lu à partir de la semaine courante :

| Chiffre | Formule |
|---|---|
| Écart avec le ferme | reste à faire − Σ jours fermes affectés ; positif = jours non couverts |
| Écart avec le provisoire | reste à faire − Σ jours fermes − Σ jours provisoires |
| Fin résultante | lundi de la semaine où le cumul (ferme + provisoire) atteint le reste à faire ; sinon « non couverte » et le manquant, jamais d'extrapolation |
| Écart à la fin contractuelle | en semaines, fin résultante − fin prévue ; `null` si non couverte |

### Règle « une seule source par chiffre » et cohérence accueil / dashboards (US-059)

Un chiffre de l'accueil du directeur n'a jamais son propre calcul : l'accueil appelle le handler du dashboard, avec son filtre par défaut (aucun filtre), et la tuile renvoie vers ce dashboard. Un test d'intégration compare chaque ligne du tableau ci-dessous.

| Chiffre de l'accueil | Dashboard | Handler | Filtre par défaut |
|---|---|---|---|
| Projets critiques, à surveiller, sous contrôle | Projets | `ConsulterDashboardProjetsHandler` | aucun ; la santé est le dernier calcul de santé (`sante_calculee` non nul), comme la liste |
| Marge perdue à terminaison (projets critiques) | Finance, projet par projet | `MargePerduProjet`, par `MargePerdueHandler` (accueil) et `ConsulterFinanceHandler` (`projetsSousMarge`) | période 12 mois, aucun filtre |
| Facturation en retard | Finance | `FinanceLecture::retard`, lu par `ConsulterFinanceHandler` et par `FacturationEnRetardHandler` (accueil) | idem |
| Intercontrat (semaine la plus exposée) | Staffing et ressources | `ConsulterRessourcesHandler` | horizon par défaut |
| Chiffres de la BU (huit tuiles) | chiffres de la BU (ADR-009) | `ChiffresBuHandler` | — (déjà une source) |

Les coûts masqués le sont sur les deux : ce qui est absent d'un dashboard l'est de l'accueil.

Décision du PO (02/01/2027) : une seule règle de marge perdue d'un projet (`MargePerduProjet`) ; l'accueil garde le cumul des projets critiques (`MargePerdueHandler`), avec un lien vers la liste de tous les projets ; Finance montre la liste des projets sous leur marge vendue (`projetsSousMarge`). Chaque chiffre porte le libellé de son périmètre. `CoherenceAccueilDashboardsTest` vérifie qu'un projet critique pèse le même montant sur les deux.

### Seuils et droits

Les seuils `occupation_sous_charge` et `occupation_surcharge` rejoignent la table `seuil` historisée (niveau `cible`, unité `pct`, `valide_depuis`), semés par migration ; la ligne la plus récente déjà valide s'applique.
Les deux écrans sont réservés au directeur et à l'administrateur (voteurs `BU_VOIR_STAFFING` et `BU_VOIR_FINANCE`, refus par défaut, 404 hors périmètre) ; le chef de projet déclare des besoins sur ses seuls projets.

### Périmètre

Hors sprint, consigné en écart admis des fiches : filtre « Site » (donnée absente), « affaires en vente » et pipeline, simulation de scénario, export CSV, boutons d'action « Proposer », « Chercher » et « Confirmer » (liste en lecture seule), impression (FR-060).
Les cibles du CA produit restent celles de l'ADR-009 (240 à 320 k€) ; la maquette Finance du sprint affiche 150 à 200 k€ sur un jeu fictif, écart à trancher par la finance (D5).

Fenêtres de l'écran « Staffing et ressources » (US-051, constat 2 de la démonstration du sprint 7) : les tuiles, « Jours libres et besoins par profil » et « À traiter » parlent des quatre premières semaines (S1 à S4, `fenetreResume`), chaque titre ou sous-titre les nomme ; « Personnes à traiter » couvre six semaines (`fenetrePersonnes`). Dans « À traiter », une personne n'est proposée que si elle est entièrement libre (aucune affectation) sur S1 à S4 ; quand personne ne l'est mais que le tableau des profils annonce des jours libres, le texte le dit (« Personne n'est entièrement libre… ; 15,5 j libres se répartissent… ») au lieu de contredire le tableau.

## Alternatives

| Option | Raison du rejet |
|---|---|
| Besoin déduit du reste à faire | aucune règle d'étalement sur les semaines n'est validée |
| Seuils 80 % et 100 % en dur | non modifiables sans redéploiement |
| Table de faits hebdomadaires dès ce sprint | lecture visée sous 200 ms avec index (`EXPLAIN` en tâche) ; à reprendre si elle dépasse |

## Conséquences

- ✅ Une formule, un test, un endroit à changer quand la finance valide ; les lanes C et D partagent ce tableau.
- ⚠️ Jours fériés ignorés, capacité facturable seulement, correspondance besoin ↔ affectation par profil du collaborateur : limites assumées, notées en `shortcut:` dans le code.
