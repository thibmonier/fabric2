# US-048: Écran « Finance » du directeur

## Métadonnées
- **ID**: US-048
- **EPIC**: EPIC-004
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 4
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-018, FR-057
- **Dépend de**: US-009, US-020, US-039
- **Bloque**: -
- **Maquette de référence**: `dashboard-finance.html` (clair) ; `dashboard-finance-sombre.html` et `dashboard-finance-mobile.html` à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** un écran « Finance » dans le menu, avec le CA produit, la marge, le carnet, la facturation et le détail par projet,
**afin** de voir ce que l'entité produit, facture et gagne.

## Écarts admis avec la maquette

- Hors périmètre, listés dans la fiche : « Exporter en CSV » ; filtre « Site » (donnée absente) ; filtre « Type de projet » limité aux types connus ; impression (FR-060).
- La marge, le coût et la marge perdue sont masqués selon `MasquageCouts` (US-008) : les colonnes disparaissent, aucun chiffre déduit.

## Critères d'Acceptation

### CA-1 (nominal) : Entrée du menu et écran
```gherkin
GIVEN un directeur connecté
WHEN il ouvre « Finance » depuis le menu latéral
THEN l'écran affiche le CA produit du mois face à la cible, la marge à terminaison, le carnet, le produit à facturer et la facturation en retard
```

### CA-2 (nominal) : Graphiques sur 12 mois
```gherkin
GIVEN douze mois d'historique
WHEN l'écran s'affiche
THEN le CA produit par mois est tracé avec la cible de 240 à 320 k€ et l'échéancier signé distingue facturé et à facturer
```

### CA-3 (nominal) : Marge et facturation par projet
```gherkin
GIVEN des projets avec contrat, produit, facturé et marge
WHEN l'écran s'affiche
THEN le tableau est trié par marge perdue décroissante avec son total, et chaque ligne renvoie à la fiche projet
```

### CA-4 (alternatif) : Filtrer par période et par client
```gherkin
GIVEN la période « 12 derniers mois »
WHEN le directeur choisit « Trimestre » et un client
THEN les totaux, les graphiques et le tableau suivent le filtre
```

### CA-5 (alternatif) : Coûts masqués
```gherkin
GIVEN les coûts masqués pour le profil
WHEN l'écran s'affiche
THEN la marge à terminaison, la marge vendue et la marge perdue sont absentes, le produit et la facturation restent
```

### CA-6 (erreur) : Chef de projet
```gherkin
GIVEN un chef de projet connecté
WHEN il tente d'ouvrir `/finance` ou `GET /api/v1/bu/finance`
THEN l'accès est refusé (403)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Écran, filtres, deux graphiques ECharts, tableau triable, thèmes clair et sombre, 375 px |
| API (API Platform) | `GET /api/v1/bu/finance?periode=&client=&type=` mêmes handler et voter que l'écran, RFC 9457 |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Réutilise les formules de l'US-020 (`CaProduit`, `CarnetCommandes`, `MargeBu`), la facturation en retard de l'US-039 et la marge perdue existante. Pas de nouvelle table.
