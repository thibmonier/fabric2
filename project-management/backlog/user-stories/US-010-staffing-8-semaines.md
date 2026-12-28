# US-010: Staffing prévu à 8 semaines par personne et par profil

## Métadonnées
- **ID**: US-010
- **EPIC**: EPIC-002
- **Sprint**: sprint-4-suivi_hebdo (prévisionnel, reporté du sprint 2)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-006
- **Dépend de**: US-002
- **Bloque**: US-019
- **Spec Technique**: tech-spec § 5.2 (Staffing8Semaines) ; architecture/erd.md (affectation)

## User Story

**En tant que** chef de projet (P-001),
**je veux** voir le staffing à venir sur 8 semaines,
**afin** de repérer un trou.

## Conversation

- Faut-il comparer le staffing au RAF du lot ?
- Les affectations viennent-elles d'un CSV Float au prototype ?

## Critères d'Acceptation

### CA-1 (nominal) : Staffing par semaine
```gherkin
GIVEN des affectations importées sur 8 semaines
WHEN la fiche s'affiche
THEN je vois par semaine les jours par personne et par profil
```

### CA-2 (alternatif) : Ferme et provisoire
```gherkin
GIVEN des affectations fermes et provisoires
WHEN la fiche s'affiche
THEN elles sont distinguées par un libellé, pas seulement par une couleur
```

### CA-3 (alternatif) : Semaine vide
```gherkin
GIVEN une semaine sans affectation
WHEN la fiche s'affiche
THEN la semaine est signalée « aucune affectation »
```

### CA-4 (erreur) : Affectation hors projet
```gherkin
GIVEN une affectation vers un projet inconnu
WHEN elle est importée
THEN elle devient une anomalie « identifiant_inconnu »
```

### CA-5 (erreur) : Absences
```gherkin
GIVEN une personne absente une semaine
WHEN la fiche s'affiche
THEN l'absence est indiquée sans aucun motif
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | FicheProjet > Staffing8Semaines (tableau accessible) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/projets/{id}/staffing?semaines=8 ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | affectation (nature ferme/provisoire), absence (sans motif) ; migration versionnée et réversible |

## Notes techniques

Import CSV d'affectations via le format commun (US-002).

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
