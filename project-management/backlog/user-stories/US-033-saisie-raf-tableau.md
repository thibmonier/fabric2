# US-033: Saisie du reste à faire en tableau unique

## Métadonnées
- **ID**: US-033
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-003
- **Dépend de**: US-032
- **Bloque**: US-034
- **Maquette de référence**: `saisie-reste-a-faire.html`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet (P-001),
**je veux** saisir le reste à faire de tous les lots dans un seul tableau,
**afin** de mettre à jour l'atterrissage en quelques secondes.

## Écarts admis avec la maquette

- Saisie par profil : hors périmètre (US-007 ne la livre pas).

## Critères d'Acceptation

### CA-1 (nominal) : Tableau
```gherkin
GIVEN 3 lots
WHEN j'ouvre la fiche
THEN un tableau montre dernière saisie, valeur enregistrée, champ « j » et un bouton désactivé par lot
```

### CA-2 (nominal) : Enregistrer
```gherkin
GIVEN je modifie un champ
WHEN j'enregistre la ligne
THEN un bandeau « Enregistré. » s'affiche, le total et les KPI sont mis à jour sans rechargement
```

### CA-3 (erreur) : Valeur invalide
```gherkin
GIVEN la valeur « -3 »
WHEN j'enregistre
THEN l'erreur est liée au champ (aria-invalid) et rien n'est enregistré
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
| UI (Live Component / Stimulus) | Un seul Live Component pour tous les lots ; contrôleur `raf-modifie` ; même handler que l'API |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
