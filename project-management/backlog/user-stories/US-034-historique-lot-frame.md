# US-034: Historique du reste à faire par lot

## Métadonnées
- **ID**: US-034
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-003
- **Dépend de**: US-033
- **Bloque**: -
- **Maquette de référence**: `saisie-reste-a-faire.html` (section historique)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet (P-001),
**je veux** consulter l'historique des saisies d'un lot,
**afin** de comprendre l'évolution de mon reste à faire.

## Écarts admis avec la maquette

- Aucun.

## Critères d'Acceptation

### CA-1 (nominal) : Choisir un lot
```gherkin
GIVEN un lot avec 2 saisies
WHEN je le choisis dans le sélecteur
THEN seul le cadre d'historique se recharge, avec date, valeur et auteur
```

### CA-2 (alternatif) : Saisie remplacée
```gherkin
GIVEN deux saisies le même jour
WHEN j'affiche l'historique
THEN la seconde indique la valeur qu'elle remplace
```

### CA-3 (nominal) : Fidélité
```gherkin
GIVEN l'écran et sa maquette, en thème clair puis sombre
WHEN je les compare côte à côte
THEN seuls subsistent les écarts justifiés par la conception, listés dans cette fiche
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Turbo Frame) | `turbo-frame` + route partielle ; sélecteur `radiogroup` accessible |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
