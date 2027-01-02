# US-071: Importer l'export Everwin des temps passés par personne et par projet (en attente d'un exemple)

## Métadonnées
- **ID**: US-071
- **EPIC**: EPIC-006
- **Sprint**: sprint-9-sources_fiche_projet
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Traçabilité
- **Implements**: FR-022, FR-020, FR-021
- **Dépend de**: US-067, US-002, US-004
- **Bloque**: -
- **Maquette de référence**: `imports*.html` ; carte « Everwin (export CSV) » : même écran que l'US-067, aucune nouvelle maquette
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** administrateur de la plateforme,
**je veux** déposer l'export Everwin des temps passés par personne et par projet et l'importer comme les autres sources,
**afin** de alimenter les temps saisis avec la source qui les porte.

## Écarts admis avec la maquette

- EN ATTENTE D'UN EXEMPLE D'EXPORT : périmètre choisi par le PO (02/01/2027) : l'export des temps passés par personne et par projet, parmi les nombreux exports qu'Everwin peut produire ; l'exemple sera fourni plus tard. Les points (3) et les tâches sont provisoires et hors engagement ferme ; aucune tâche de code ne démarre avant l'analyse de l'exemple (TASK de la fiche).
- Hors engagement : le sprint est engagé à 35 points sans cette story ; elle passe à 38 points si l'exemple arrive avant le milieu du sprint.

## Critères d'Acceptation

### CA-1 (nominal) : Lecture d'un export Everwin
```gherkin
GIVEN un export Everwin des temps passés par personne et par projet, au format décrit par l'exemple fourni
WHEN l'administrateur le dépose
THEN les temps par personne et par projet sont lus au format commun, rattachés par les correspondances, avec le même contrôle que les autres sources
```

### CA-2 (nominal) : Rejeu à l'identique
```gherkin
GIVEN un export déjà importé
WHEN il est déposé une seconde fois
THEN aucun temps n'est dupliqué (FR-021)
```

### CA-3 (alternatif) : Identifiant inconnu
```gherkin
GIVEN une personne ou un projet sans correspondance
WHEN l'import est contrôlé
THEN la ligne est signalée comme anomalie, sans créer l'objet
```

### CA-4 (erreur) : Fichier non conforme
```gherkin
GIVEN un fichier dont l'en-tête n'est pas celui d'Everwin
WHEN il est déposé
THEN il est refusé avant toute écriture avec la première ligne fautive nommée
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Application | `EverwinSourceAdapter` implémente `SourceAdapter` |
| Infrastructure | Analyseur du format d'export d'Everwin, à définir sur l'exemple fourni |
| UI (Twig / Live Components) | Source Everwin proposée sur l'écran Imports existant |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Bloquée par le PO : un exemple d'export Everwin anonymisé. Même démarche que l'US-067 : fixtures fictives, aucune donnée réelle versionnée.
