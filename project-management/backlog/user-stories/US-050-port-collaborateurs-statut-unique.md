# US-050: Port de lecture des collaborateurs et statut unique

## Métadonnées
- **ID**: US-050
- **EPIC**: EPIC-004
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-018, FR-030
- **Dépend de**: US-025, US-012, US-016
- **Bloque**: -
- **Maquette de référence**: Aucune : refactorisation sans changement visible.
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** développeur de La Fabrique,
**je veux** que le module Projet lise les collaborateurs par un port et qu'un seul type porte le statut vert, orange ou rouge,
**afin** de supprimer le couplage par table entre modules et la duplication des deux énumérations (règle 05).

## Écarts admis avec la maquette

- Aucun écart visible. Les valeurs stockées (`vert`, `orange`, `rouge`) ne changent pas : aucune migration.

## Critères d'Acceptation

### CA-1 (nominal) : Lecture par un port
```gherkin
GIVEN la pseudonymisation de la synthèse IA
WHEN elle cherche les personnes connues
THEN elle passe par un port du noyau partagé, sans SQL sur `collaborateur` depuis le module Projet
```

### CA-2 (nominal) : Statut unique
```gherkin
GIVEN les 38 fichiers qui utilisent `Statut` ou `StatutCalcule`
WHEN les deux énumérations sont fusionnées
THEN un seul type existe, les libellés et gravités sont identiques et les scénarios existants passent
```

### CA-3 (erreur) : Aucune dérive de couche
```gherkin
GIVEN la configuration Deptrac
WHEN l'analyse s'exécute
THEN `ProjetInfrastructure` ne dépend ni d'Integration ni de Staffing, et aucune exception n'a été ajoutée
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Domaine / Infrastructure | Port dans `Shared/Application`, adaptateur DBAL côté Integration ou Staffing, `Statut` fusionné avec ses deux fabriques |
| Qualité | PHPStan niveau max, Deptrac sans nouvelle exception |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Audit technique du sprint 6, constat 6. Fusion à livrer en premier (lane E) : 38 fichiers touchés, conflits probables si elle arrive après les autres lanes.

## Réalisation

- `Statut` absorbe `StatutCalcule` : `Statut::depuis($texte, $champ)` (saisie) et `Statut::depuisNiveaux($niveaux)` (moteur d'alertes). Valeurs stockées inchangées, aucune migration.
- Port `Shared\Application\NomsCollaborateurs`, adaptateur `Integration\Infrastructure\Doctrine\DbalNomsCollaborateurs` ; `PersonnesConnues` et `DbalPersonnesConnues` supprimés, aucune exception Deptrac.
- Test d'architecture `tests/Architecture/ModuleProjetSansTableCollaborateurTest.php`. Dette connue, hors périmètre : `DbalStaffingLecture` joint encore `collaborateur` ; elle est listée dans le test avec un `shortcut:` et sera reprise avec US-047.
