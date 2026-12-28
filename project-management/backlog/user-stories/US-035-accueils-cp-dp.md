# US-035: Accueils chef de projet et directeur conformes aux maquettes

## Métadonnées
- **ID**: US-035
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-012, FR-015
- **Dépend de**: US-030
- **Bloque**: -
- **Maquette de référence**: `accueil-chef-de-projet.html`, `accueil-directeur.html`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet (P-001) ou directeur (P-002),
**je veux** un accueil qui reprend la maquette avec les chiffres déjà calculables,
**afin** de voir d'emblée où en sont mes projets.

## Écarts admis avec la maquette

- Alertes, « À faire cette semaine », temps saisis, facturé, décisions, intercontrat, staffing : états vides explicites (US-009 à US-020).
- Marges masquées exclues des agrégats ; « Marge perdue » absente sans droit coûts.

## Critères d'Acceptation

### CA-1 (nominal) : Accueil CP
```gherkin
GIVEN un CP avec 3 projets
WHEN j'ouvre l'accueil
THEN je vois le titre éditorial, les KPI dérive et marge agrégés, et le tableau « Mes projets »
```

### CA-2 (alternatif) : Pas d'alerte
```gherkin
GIVEN aucune alerte disponible
WHEN j'ouvre l'accueil
THEN la section dit « Aucune alerte », sans chiffre inventé
```

### CA-3 (erreur) : Coûts masqués
```gherkin
GIVEN un projet à marge masquée
WHEN les KPI sont agrégés
THEN il en est exclu et la note le dit
```

### CA-4 (nominal) : Fidélité
```gherkin
GIVEN l'écran et sa maquette, en thème clair puis sombre
WHEN je les compare côte à côte
THEN seuls subsistent les écarts justifiés par la conception, listés dans cette fiche
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI | Composants US-030 |
| Application | Agrégats calculés depuis `IndicateursProjetHandler` |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
