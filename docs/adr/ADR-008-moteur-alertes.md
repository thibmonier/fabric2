# ADR-008 — Moteur d'alertes : règles du CDC §10, santé calculée et seuils en base

- **Statut** : Accepté
- **Date** : 2026-12-29
- **Références** : US-016, US-017, FR-016, CDC §10, ADR-003 (faits quotidiens), réponses retenues du sprint 5 (PO, 2026-12-29)

## Contexte

Le sprint 4 évaluait un seul seuil critique (« consommé > budget révisé », `SeuilCritique`, avec un `shortcut:`) et
l'échéance non facturée (US-009). Un projet doit passer en rouge dès qu'un seuil critique est franchi, quoi que le chef de
projet saisisse, et une alerte doit se fermer seule quand sa cause disparaît. Les seuils du CDC §10 ne sont pas validés par
la finance : ils doivent rester modifiables sans redéploiement.

## Décision

### Règles évaluées

| Règle (`regle`) | Niveau | Formule | Seuil par défaut | Donnée de référence |
|---|---|---|---|---|
| `derive_budget` | orange / rouge | (atterrissage − budget révisé) / budget révisé | orange ≥ 5 %, rouge ≥ 10 % | atterrissage et budget non nuls |
| `consomme_superieur_budget` | rouge | consommé > budget révisé (strict) | aucun (comparaison) | budget révisé (ou vendu) |
| `echeance_non_facturee` | orange / rouge | jours de retard d'une échéance non facturée | orange ≥ 5 j, rouge ≥ 15 j | échéance existante (une alerte par échéance) |
| `point_hebdo_manquant` | orange | aucun point pour la semaine en cours, N jours après le lundi | orange à 3 j (le jeudi) | au moins un point déjà enregistré |
| `reste_a_faire_ancien` | orange / rouge | jours depuis la dernière saisie de reste à faire | orange ≥ 14 j, rouge ≥ 28 j | au moins une saisie |

Pas d'alerte sur la marge (réponse du PO). Sans donnée de référence, une règle ne produit aucune alerte (jamais d'alerte
fausse). La dérive négative ou sous le seuil n'alerte pas.

### Santé calculée

- `StatutCalcule` (vert, orange, rouge) est le niveau le plus grave de toutes les alertes du projet ; il est écrit dans la
  **nouvelle colonne `fait_quotidien_projet.sante_calculee`** (nullable : tant qu'aucun recalcul n'a eu lieu, la santé est
  « non évaluée », jamais verte par défaut). `statut_calcule` garde son sens (complétude du fait, ADR-003).
- Un statut saisi par le chef de projet (point hebdomadaire) ne masque jamais un rouge calculé : le statut affiché reste rouge.
- « Aucune analyse du chef de projet » : projet rouge sans point hebdomadaire pour la semaine en cours.

### Cycle de vie des alertes

- Une seule alerte ouverte par projet et règle (index unique partiel `(projet_id, regle) WHERE echeance_id IS NULL AND
  close_le IS NULL`) ; une par échéance pour `echeance_non_facturee` (index existant).
- Le recalcul ouvre, change le niveau ou clôt (avec la date) : il est idempotent, le rejouer ne change rien. La valeur, le seuil
  franchi, l'unité et une phrase d'explication sans donnée personnelle sont stockés sur l'alerte.

### Seuils

Table `seuil` historisée : `(regle, niveau, valide_depuis)` → `valeur`, `unite`. La valeur en vigueur est la plus récente
dont `valide_depuis` est passée. Sans ligne, les valeurs du tableau ci-dessus s'appliquent (jamais d'alerte muette).

### Déclenchement

Le recalcul d'un projet est un message `RecalculerProjetMessage` (asynchrone, atomique par projet) émis par le port
`Shared\Application\ProjetsModifies` à la fin d'un lot importé, à l'enregistrement d'un point hebdomadaire et d'une saisie de
reste à faire. 3 réessais puis file `failed` ; un échec ne laisse aucune alerte partielle (lecture et calcul d'abord, écritures
ensuite dans une transaction). La file d'échec est lisible sur l'écran Imports.

## Alternatives écartées

- **Réutiliser `statut_calcule`** : colonne déjà occupée par la complétude du fait ; mélanger deux sens fausserait les lectures existantes.
- **Calculer la santé à la lecture** : coûteux sur l'accueil (une évaluation par projet à chaque affichage) et sans trace des alertes closes.
- **Alerte sur la marge** : refusé par le PO.

## Conséquences

- `SeuilCritique` et son `shortcut:` disparaissent ; `RecalculerEcheancesHandler` reste pour la règle d'échéance.
- Les listes lisent la santé du dernier fait (`sante_calculee`) : elle est aussi fraîche que le dernier recalcul.
- `shortcut:` les seuils se modifient en base (pas d'écran d'administration), à améliorer quand la finance les aura validés.
