# US-049: Refactoriser les indicateurs de la BU selon l'OCP

## Métadonnées
- **ID**: US-049
- **EPIC**: EPIC-004
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-018
- **Dépend de**: US-020
- **Bloque**: -
- **Maquette de référence**: Aucune : refactorisation sans changement visible.
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** développeur de La Fabrique,
**je veux** que chaque indicateur de la BU soit une stratégie et que les classes de lecture respectent la limite de taille,
**afin** de ajouter un indicateur sans modifier le code existant (règles 04 et 05).

## Écarts admis avec la maquette

- Aucun écart : les écrans, l'API et les valeurs affichées restent identiques, vérifié par des tests de caractérisation écrits avant le changement.

## Critères d'Acceptation

### CA-1 (nominal) : Comportement inchangé
```gherkin
GIVEN les tests de caractérisation de `ChiffresBuHandler` et de l'API des chiffres écrits avant la refactorisation
WHEN les indicateurs deviennent des stratégies
THEN ils passent sans modification, ainsi que les scénarios Behat de l'US-020
```

### CA-2 (nominal) : Ajout d'un indicateur
```gherkin
GIVEN une stratégie d'indicateur de test
WHEN elle est enregistrée
THEN elle apparaît dans le bloc sans modifier `IndicateurBu` ni le handler
```

### CA-3 (nominal) : Tailles
```gherkin
GIVEN les classes concernées
WHEN PHPStan et l'audit de taille s'exécutent
THEN aucune méthode ne dépasse 20 lignes et aucune classe 200 lignes dans `ChiffresBu`, `ChiffreBuVue`, `MoisChiffres` et `DbalChiffresBuLecture`
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Domaine / Application | Interface `Indicateur`, une classe par indicateur, registre injecté par balise de service, plus aucun `match` sur le type |
| Qualité | PHPStan niveau max, Deptrac, Infection sur les nouvelles classes |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Audit technique du sprint 6, constat 5 (`audit-technique-s6.md`). Première tâche du sprint pour la lane B : les tuiles de l'US-044 en dépendent.
