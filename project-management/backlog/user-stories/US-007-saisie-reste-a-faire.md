# US-007: Saisir le reste à faire par lot ou par profil

## Métadonnées
- **ID**: US-007
- **EPIC**: EPIC-002
- **Sprint**: sprint-2-fiche_projet (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-003
- **Dépend de**: US-006
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 4.2 (exemple), § 6.3 (ResteAFaireSaisi) ; architecture/erd.md (reste_a_faire)

## User Story

**En tant que** chef de projet (P-001),
**je veux** actualiser le reste à faire d'un lot,
**afin** que l'atterrissage soit juste.

## Conversation

- La saisie par profil est-elle utile dès le prototype ou la saisie par lot suffit-elle ?
- Un commentaire est-il obligatoire quand le RAF augmente ?

## Critères d'Acceptation

### CA-1 (nominal) : Saisie historisée
```gherkin
GIVEN un lot de mon projet
WHEN je saisis un RAF de 12,5 j
THEN la valeur est historisée avec auteur et date et l'atterrissage est recalculé
```

### CA-2 (alternatif) : Historique
```gherkin
GIVEN trois saisies successives
WHEN j'ouvre l'historique du lot
THEN les trois valeurs sont listées, la plus récente en premier, aucune n'est écrasée
```

### CA-3 (alternatif) : Saisie par l'API
```gherkin
GIVEN le même lot
WHEN j'appelle POST /api/v1/lots/{id}/restes-a-faire
THEN le résultat est identique à la saisie à l'écran
```

### CA-4 (erreur) : Valeur invalide
```gherkin
GIVEN un RAF négatif ou non numérique
WHEN je le soumets
THEN il est refusé avec un message sur le champ (422)
```

### CA-5 (erreur) : Lot d'un autre projet
```gherkin
GIVEN le profil CP
WHEN il saisit un RAF sur un lot d'un projet qui n'est pas le sien
THEN la saisie est refusée (403) à l'écran et dans l'API
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | SaisieResteAFaire (Live Component) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | POST/GET /api/v1/lots/{id}/restes-a-faire ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | reste_a_faire (ajout seul, saisi_par, saisi_le) ; migration versionnée et réversible |

## Notes techniques

Événement ResteAFaireSaisi → recalcul des faits par le worker.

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
