# US-014: Fil de notes CP / DP avec décisions et actions

## Métadonnées
- **ID**: US-014
- **EPIC**: EPIC-003
- **Sprint**: sprint-3-suivi_hebdo (prévisionnel)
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

## Notes techniques

Contenu des notes jamais journalisé.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 3` | - |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

0/0 tasks complétées (0%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [ ] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [ ] Tests unitaires passent
- [ ] Tests d'intégration passent (dont droits écran et API)
- [ ] Documentation mise à jour (OpenAPI exporté)
