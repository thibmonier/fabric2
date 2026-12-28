# US-032: Fiche projet conforme à la maquette

## Métadonnées
- **ID**: US-032
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 8
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-002, FR-004
- **Dépend de**: US-026, US-030
- **Bloque**: US-033
- **Maquette de référence**: `fiche-projet.html` ; marge masquée de US-026
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet (P-001),
**je veux** une fiche projet avec en-tête, cartes KPI et calcul de la marge,
**afin** de lire l'état de mon projet d'un coup d'œil.

## Écarts admis avec la maquette

- Badge de santé, prochain jalon, Facturé, graphiques, échéancier, notes : états vides justifiés (US-009, US-012, US-013, US-014, US-022).
- Blocs « Détail de la formule » conservés (traçabilité US-006 et US-008).

## Critères d'Acceptation

### CA-1 (nominal) : Cartes KPI
```gherkin
GIVEN un projet avec indicateurs
WHEN j'ouvre la fiche
THEN je vois l'en-tête, les cartes Atterrissage, Marge à terminaison et Avancement, avec la note « X consommés + Y restants, pour Z vendus »
```

### CA-2 (alternatif) : Calcul de la marge
```gherkin
GIVEN une marge calculée
WHEN je regarde « Calcul de la marge »
THEN je vois contrat, coût du consommé, coût du reste et marge
```

### CA-3 (erreur) : Marge masquée
```gherkin
GIVEN une marge masquée
WHEN j'ouvre la fiche
THEN la carte affiche « Masquée » et le motif ; aucun euro dans le HTML
```

### CA-4 (alternatif) : Formule
```gherkin
GIVEN une carte KPI
WHEN je déplie le détail de la formule
THEN formule et termes sont affichés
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
| UI | Composants US-030 ; `data-indicateur` et `data-detail` conservés |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
