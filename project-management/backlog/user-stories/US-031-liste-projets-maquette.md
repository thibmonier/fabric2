# US-031: Liste des projets conforme à la maquette

## Métadonnées
- **ID**: US-031
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 8
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-001
- **Dépend de**: US-029, US-030
- **Bloque**: -
- **Maquette de référence**: `liste-projets.html`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet (P-001),
**je veux** voir mes projets avec vendu, consommé, reste, atterrissage, dérive et marge finale, triés par dérive,
**afin** de repérer d'abord les projets qui dérivent.

## Écarts admis avec la maquette

- Colonnes Santé, 8 semaines, Prochain jalon : état vide justifié (US-012, US-013, historique non stocké).
- Marge finale masquée (US-008) : motif à la place du chiffre.

## Critères d'Acceptation

### CA-1 (nominal) : Colonnes et tri
```gherkin
GIVEN 4 projets
WHEN j'ouvre « Projets »
THEN le tableau est trié par dérive décroissante, avec le client en sous-ligne et aria-sort sur Dérive
```

### CA-2 (alternatif) : Dérive non calculable
```gherkin
GIVEN un projet au vendu nul
WHEN je trie par dérive
THEN il est en dernier, « non calculable », sans couleur
```

### CA-3 (alternatif) : Recherche sans résultat
```gherkin
GIVEN je cherche « zéphyr »
WHEN la liste s'affiche
THEN elle dit « Aucun projet ne correspond à « zéphyr » »
```

### CA-4 (erreur) : Marge masquée
```gherkin
GIVEN une marge masquée
WHEN la liste s'affiche
THEN la colonne montre le motif, aucun montant
```

### CA-5 (nominal) : Fidélité
```gherkin
GIVEN l'écran et sa maquette, en thème clair puis sombre
WHEN je les compare côte à côte
THEN seuls subsistent les écarts justifiés par la conception, listés dans cette fiche
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI | Composants US-030 ; défilement horizontal dans la carte |
| Application | `ListerProjets` enrichi via `IndicateursProjetHandler`, tri par dérive, filtre `q` ; API inchangée ou enrichie à l'identique |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
