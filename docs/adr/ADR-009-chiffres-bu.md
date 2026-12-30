# ADR-009 — Chiffres de pilotage de la BU : formules, cibles et mois de référence

- **Statut** : Accepté
- **Date** : 2026-12-30
- **Références** : CDC §10, FR-018, US-020, ADR-003 (formules uniques et isolées), ADR-008 (table `seuil` historisée)

## Contexte

L'accueil du directeur affiche huit chiffres du mois (TACE, intercontrat, congés, CA produit, marge, TJM réalisé, carnet de commandes,
facturation du mois) avec leur cible quand elle existe, et leur tendance sur six mois. La finance n'a pas encore validé les formules ni les cibles :
elles doivent rester isolées, testées, et modifiables sans redéploiement (ADR-003).

## Décision

**Mois de référence** : le mois demandé (`mois=AAAA-MM`, mois en cours par défaut, jamais dans le futur). Le mois en cours est évalué « à date » (du 1er à aujourd'hui,
fuseau Europe/Paris) ; un mois passé l'est en entier. La tendance couvre les six mois qui finissent au mois demandé. Jours ouvrés = lundi à vendredi (les jours fériés ne sont pas retirés).

**Formules** (une classe pure par chiffre dans `Statistiques\Domain`, testée à 100 %, valeur absente = `null`, jamais zéro) :

| Chiffre | Formule | Source | Cible par défaut |
|---|---|---|---|
| Disponible | personnes facturables × jours ouvrés − jours de congés | `collaborateur`, `absence` | — |
| TACE (`Tace`) | jours facturables saisis ÷ disponible, en % | `temps` (facturable) | 85 % (`tace_cible`) |
| Intercontrat | max(0, disponible − jours affectés ferme et provisoire) ÷ disponible, en % | `affectation` | aucune |
| Congés | jours de congés ÷ (personnes facturables × jours ouvrés), en % | `absence` | aucune |
| CA produit (`CaProduit`) | Σ projets avec montant et budget : montant du contrat ÷ budget en jours des lots × jours facturables du mois | `projet`, `lot`, `temps` | 240 000 à 320 000 € (`ca_produit_min`, `ca_produit_max`) |
| Marge (`MargeBu`) | (CA produit − coût des mêmes jours) ÷ CA produit, en % ; coût au tarif du profil en vigueur | `cout_profil` | aucune |
| TJM réalisé (`TjmRealise`) | CA produit ÷ jours facturables des projets valorisés | idem CA produit | aucune |
| Carnet (`CarnetCommandes`) | Σ montant du contrat × (1 − avancement), avancement = consommé ÷ (consommé + reste à faire) en fin de période | `fait_quotidien_projet`, `projet` | aucune |
| Facturation du mois | Σ montants des échéances facturées ou encaissées dont la date de facturation est dans le mois | `echeance` | aucune |

Un projet sans montant, sans budget ou sans reste à faire saisi est écarté de la somme qui le concerne ; si aucun projet n'est calculable le chiffre est « non disponible ».
Sans aucun temps importé sur le mois, TACE, CA produit, marge et TJM sont « non disponibles » ; sans affectation, l'intercontrat l'est ; sans échéance facturée, la facturation du mois l'est.
Chaque chiffre porte la date du dernier import de sa source (fraîcheur).

**Cibles** : lignes de la table `seuil` historisée (`tace_cible`, `ca_produit_min`, `ca_produit_max`, niveau `cible`), semées par migration, la plus récente déjà valide s'applique ;
sans ligne, le chiffre n'a pas de cible. `NiveauCible` juge la valeur : sous la cible, dans la cible, au-dessus. Les cibles du CA produit sont celles de la maquette `dashboard-finance` (décision du PO du 30/12/2026).

**Droits et masquage** : `BuVoter` (`BU_VOIR_CHIFFRES`) accepte le directeur et l'administrateur, refuse le chef de projet. La marge et le CA produit passent par `MasquageCouts` (US-008) : masqués, ils sortent vides avec leur motif.

## Alternatives

| Option | Raison du rejet |
|---|---|
| Table de faits mensuels dès ce sprint | lecture mesurée sous 200 ms sur le jeu fictif ; à reprendre si elle dépasse (même `shortcut` que l'activité) |
| Cibles en dur dans le code | non modifiables sans redéploiement |
| Dernier mois clos | décision du PO : mois en cours « à date » |

## Conséquences

- ✅ Une formule, un test, un endroit à changer quand la finance valide.
- ⚠️ Jours fériés ignorés, congés comptés par semaine (lundi dans la période), avancement tiré des faits quotidiens : limites assumées, notées en `shortcut:` dans le code.
