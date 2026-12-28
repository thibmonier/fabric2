# US-003: Liste de mes projets avec consommé, mêmes droits à l'écran et dans l'API

## Métadonnées
- **ID**: US-003
- **EPIC**: EPIC-001
- **Sprint**: sprint-1-walking_skeleton (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-001, FR-019
- **Dépend de**: US-002
- **Bloque**: US-006, US-009, US-014, US-015
- **Spec Technique**: tech-spec § 4.1 (GET /projets), § 7.2 ; architecture/api.md (droits par profil)

## User Story

**En tant que** chef de projet (P-001),
**je veux** la liste de mes projets avec leur consommé,
**afin** de voir lesquels dérivent.

## Conversation

- Quel tri par défaut tant que la dérive n'est pas calculée (sprint 2) : consommé ou nom ?
- Faut-il afficher les projets terminés ?

## Critères d'Acceptation

### CA-1 (nominal) : Mes projets seulement
```gherkin
GIVEN un CP avec 3 projets sur 12 dans le jeu fictif
WHEN il ouvre la liste
THEN il voit ses 3 projets seulement, avec le consommé en jours
```

### CA-2 (alternatif) : Vue directeur
```gherkin
GIVEN le profil DP
WHEN il ouvre la liste
THEN il voit les 12 projets
```

### CA-3 (alternatif) : Même liste par l'API
```gherkin
GIVEN le profil CP
WHEN il appelle GET /api/v1/projets
THEN il reçoit les mêmes 3 projets que l'écran
```

### CA-4 (erreur) : Projet d'un autre CP par l'écran
```gherkin
GIVEN le profil CP
WHEN il ouvre /projets/{id} d'un projet qui n'est pas le sien
THEN la réponse est 403
```

### CA-5 (erreur) : Projet d'un autre CP par l'API
```gherkin
GIVEN le profil CP
WHEN il appelle GET /api/v1/projets/{id} d'un projet qui n'est pas le sien
THEN la réponse est 403 en problem+json
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | ListeProjets (tableau triable) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/projets, GET /api/v1/projets/{id} ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | projet, temps ; extension Doctrine de filtrage par périmètre ; migration versionnée et réversible |

## Notes techniques

ProjetVoter (refus par défaut) partagé par contrôleur Twig et opérations API Platform. Premier test de parité écran/API (API-01).

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 1` | - |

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
