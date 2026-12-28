# US-019: Activité des 4 semaines suivantes et alertes de staffing

## Métadonnées
- **ID**: US-019
- **EPIC**: EPIC-004
- **Sprint**: sprint-5-alertes_accueils (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-017
- **Dépend de**: US-010, US-022
- **Bloque**: US-020
- **Spec Technique**: tech-spec § 5.2 (ActiviteQuatreSemaines) ; ADR-003 ; erd.md (fait_quotidien_personne)

## User Story

**En tant que** directeur de La Fabrique (P-002),
**je veux** voir l'activité des 4 semaines suivantes,
**afin** d'anticiper l'intercontrat.

## Conversation

- Seuils d'intercontrat hebdomadaire (10 % / 15 %) à confirmer ?
- Faut-il la liste nominative des personnes sans mission ?

## Critères d'Acceptation

### CA-1 (nominal) : Activité par semaine
```gherkin
GIVEN les affectations du jeu fictif
WHEN l'accueil DP s'affiche
THEN par semaine : ferme, provisoire, congés, sans mission et taux d'intercontrat
```

### CA-2 (alternatif) : Alerte d'intercontrat
```gherkin
GIVEN un taux d'intercontrat de 12 % une semaine
WHEN l'accueil s'affiche
THEN la semaine est signalée orange avec un libellé
```

### CA-3 (alternatif) : Tableau de données
```gherkin
GIVEN le graphique d'activité
WHEN je consulte la version tableau
THEN les mêmes valeurs sont lisibles au clavier et au lecteur d'écran
```

### CA-4 (erreur) : Motif d'absence
```gherkin
GIVEN des absences importées
WHEN l'accueil s'affiche
THEN aucun motif d'absence n'est affiché ni présent dans l'API
```

### CA-5 (erreur) : Personne non facturable
```gherkin
GIVEN une personne non facturable sans mission
WHEN le taux est calculé
THEN elle n'entre pas dans le taux d'intercontrat
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Accueil DP > ActiviteQuatreSemaines (graphique + tableau) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/bu/activite?semaines=4 ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | fait_quotidien_personne, affectation, absence ; migration versionnée et réversible |

## Notes techniques

Formule TauxIntercontrat (CDC §10).

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 4` | - |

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
