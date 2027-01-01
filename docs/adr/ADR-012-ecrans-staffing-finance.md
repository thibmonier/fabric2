# ADR-012 — Écrans Staffing et Finance : formules, seuils et périmètre

- **Statut** : Accepté
- **Date** : 2026-12-31
- **Références** : CDC §10, FR-017, FR-018, FR-043, FR-057, US-046, US-047, US-048, ADR-003 (formules uniques et isolées), ADR-008 (table `seuil` historisée), ADR-009 (chiffres de la BU)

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
| Marge perdue d'un projet | marge vendue − marge à terminaison, en euros (existante) ; total = somme des écarts positifs | idem | — |

Marge à terminaison, marge vendue, marge perdue et coûts passent par `MasquageCouts` (US-008) : masqués, ils sortent sans chiffre et le motif prend leur place.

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
