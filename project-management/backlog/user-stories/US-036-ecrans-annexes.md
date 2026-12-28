# US-036: Connexion, accueil administrateur, imports et correspondances dans la charte

## Métadonnées
- **ID**: US-036
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-020, FR-022
- **Dépend de**: US-026, US-030
- **Bloque**: -
- **Maquette de référence**: maquettes ajoutées par US-026
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** administrateur (P-004),
**je veux** des écrans d'administration conformes aux maquettes de US-026,
**afin** de travailler dans la même charte que le reste de l'application.

## Écarts admis avec la maquette

- Selon les maquettes validées de US-026.

## Critères d'Acceptation

### CA-1 (nominal) : Imports
```gherkin
GIVEN un administrateur
WHEN j'ouvre Imports
THEN dépôt et suivi utilisent les composants de la charte, statuts avec icône et texte
```

### CA-2 (alternatif) : Suivi en cadre
```gherkin
GIVEN un import en cours
WHEN son statut change
THEN seul le cadre de suivi se met à jour (turbo-frame)
```

### CA-3 (erreur) : Import rejeté
```gherkin
GIVEN un import rejeté
WHEN je regarde son suivi
THEN le badge « Rejeté » porte texte et icône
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
| UI | Composants US-030 ; tests `data-*` existants conservés |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
