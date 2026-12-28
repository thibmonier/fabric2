# US-006: Vendu, consommé, reste à faire et atterrissage sur la fiche projet

## Métadonnées
- **ID**: US-006
- **EPIC**: EPIC-002
- **Sprint**: sprint-2-fiche_projet (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-002
- **Dépend de**: US-003
- **Bloque**: US-007, US-008, US-011, US-016
- **Spec Technique**: tech-spec § 5.1 (Formule, RecalculerFaits) ; ADR-003 ; architecture/api.md (indicateurs)

## User Story

**En tant que** chef de projet (P-001),
**je veux** voir vendu, consommé, reste à faire et atterrissage en jours et en euros,
**afin** de connaître l'atterrissage de mon projet.

## Conversation

- La période par défaut est-elle « depuis le début du projet » ?
- Les euros du consommé sont-ils visibles par le CP (D5) ?

## Critères d'Acceptation

### CA-1 (nominal) : Atterrissage calculé
```gherkin
GIVEN un projet avec 98 j consommés et 44,5 j de RAF
WHEN la fiche s'affiche
THEN l'atterrissage vaut 142,5 j (consommé + RAF) et le consommé égale la somme importée
```

### CA-2 (alternatif) : Dérive
```gherkin
GIVEN un budget révisé de 135 j
WHEN la fiche s'affiche
THEN la dérive vaut 7,5 j (atterrissage − budget révisé)
```

### CA-3 (alternatif) : Formule affichée
```gherkin
GIVEN la fiche ouverte
WHEN j'ouvre le détail de l'atterrissage
THEN la formule et ses termes sont affichés, identiques à l'API
```

### CA-4 (erreur) : Aucun reste à faire
```gherkin
GIVEN un lot sans RAF saisi
WHEN la fiche s'affiche
THEN le RAF est indiqué « non saisi » et l'atterrissage n'est pas calculé, sans valeur trompeuse
```

### CA-5 (erreur) : Projet sans temps
```gherkin
GIVEN un projet sans aucun temps importé
WHEN la fiche s'affiche
THEN le consommé vaut 0 j sans erreur et l'avancement n'est pas divisé par zéro
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | FicheProjet > Indicateurs ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/projets/{id}/indicateurs ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | fait_quotidien_projet, temps, reste_a_faire ; migration versionnée et réversible |

## Notes techniques

Classes Atterrissage, Derive, Avancement dans Statistiques\Domain, testées à 100 %.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 2` | - |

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
