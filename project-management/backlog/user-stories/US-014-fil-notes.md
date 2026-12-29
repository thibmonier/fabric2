# US-014: Fil de notes CP / DP avec décisions et actions

## Métadonnées
- **ID**: US-014
- **EPIC**: EPIC-003
- **Sprint**: sprint-4-suivi_hebdo
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-010
- **Dépend de**: US-003
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 1.5 (Note, recherche plein texte) ; architecture/erd.md (note, index GIN)

## User Story

**En tant que** chef de projet (P-001),
**je veux** un fil de notes partagé avec le directeur,
**afin** de garder les décisions.

## Conversation

- Une note est-elle modifiable après publication ?
- Les actions ont-elles un responsable et une échéance ?

## Critères d'Acceptation

### CA-1 (nominal) : Note enregistrée
```gherkin
GIVEN la fiche d'un de mes projets
WHEN j'enregistre une note de type « décision »
THEN elle est datée, attribuée et classée « décision »
```

### CA-2 (alternatif) : Recherche
```gherkin
GIVEN 20 notes sur le projet
WHEN je cherche « recette »
THEN seules les notes contenant ce mot sont listées
```

### CA-3 (alternatif) : Filtre par type
```gherkin
GIVEN des notes, décisions et actions
WHEN je filtre sur « action »
THEN seules les actions sont listées
```

### CA-4 (erreur) : Note vide
```gherkin
GIVEN un contenu vide
WHEN je l'enregistre
THEN elle est refusée (422)
```

### CA-5 (erreur) : Projet d'un autre CP
```gherkin
GIVEN le profil CP
WHEN il ajoute une note à un projet qui n'est pas le sien
THEN la réponse est 403 à l'écran et dans l'API
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | FicheProjet > FilNotes (utilisable sur mobile) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET/POST /api/v1/projets/{id}/notes?q=&type= ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | note (tsvector recherche, index GIN) ; migration versionnée et réversible |

## Réponses par défaut appliquées (sprint-goal.md)

- Une note n'est plus modifiable après publication ; une action a un responsable et une échéance facultative.

## Écarts admis avec la maquette

- Le bloc « Notes et décisions » reste dans la rangée de la fiche (demi-largeur) : le formulaire et le fil s'empilent au lieu d'être côte à côte comme sur la page de la maquette.
- Pastille « Note » et « Action » en `--color-border` (la maquette utilise un gris légèrement plus clair, sans jeton équivalent).
- Responsable : le chef de projet du projet et la personne connectée seulement (le module Projet ne lit pas la liste des profils) ; `shortcut` commenté dans `FilNotes::responsables()`.
- Échéance saisie en texte `jj/mm/aaaa` (comme la maquette) ; l'API prend `aaaa-mm-jj`.
- Comparaison faite en clair sur l'application (capture) ; le thème sombre n'a pas été comparé côte à côte (mêmes jetons, vérifiés par `ThemeTest`).

## Notes techniques

Contenu des notes jamais journalisé.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| TASK-171 | [DES] | Maquette du fil de notes | - |
| TASK-172 | [DB] | Table note et index plein texte | 1,5h |
| TASK-173 | [BE] | Ajout de note, recherche et filtre | 2,5h |
| TASK-174 | [BE] | API des notes | 1,5h |
| TASK-175 | [FE-WEB] | Live Component FilNotes | 3h |
| TASK-176 | [TEST] | Behat fil de notes et parité écran/API | 2h |
| TASK-177 | [REV] | Revue DoD et fidélité US-014 | 1h |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

0/0 tasks complétées (0%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [x] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [x] Tests unitaires passent
- [x] Tests d'intégration passent (dont droits écran et API)
- [x] Documentation mise à jour (OpenAPI exporté)
