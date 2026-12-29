# US-012: Cotations par axe et statut global justifié

## Métadonnées
- **ID**: US-012
- **EPIC**: EPIC-003
- **Sprint**: sprint-4-suivi_hebdo
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-008
- **Dépend de**: US-011
- **Bloque**: US-016
- **Spec Technique**: tech-spec § 1.5 (JustificationStatut) ; architecture/erd.md (cotation)

## User Story

**En tant que** chef de projet (P-001),
**je veux** coter délais, périmètre et qualité, budget et relation client, avec tendance,
**afin** de signaler la santé de mon projet.

## Conversation

- Échelle de cotation : vert, orange, rouge suffisent-ils ?
- La tendance est-elle saisie ou calculée ?

## Critères d'Acceptation

### CA-1 (nominal) : Cotation complète
```gherkin
GIVEN un point ouvert
WHEN je cote les 4 axes avec leur tendance
THEN les cotations sont enregistrées avec le point
```

### CA-2 (alternatif) : Statut cohérent
```gherkin
GIVEN tous les axes verts
WHEN je mets un statut global vert
THEN aucune justification n'est demandée
```

### CA-3 (alternatif) : Justification fournie
```gherkin
GIVEN un axe rouge
WHEN je mets un statut global orange avec une justification
THEN le point est enregistré
```

### CA-4 (erreur) : Justification manquante
```gherkin
GIVEN un axe rouge
WHEN je mets un statut global plus favorable sans justification
THEN l'enregistrement est refusé (422) avec un message sur le champ
```

### CA-5 (erreur) : Seuil critique
```gherkin
GIVEN un seuil critique franchi sur le projet
WHEN je mets un statut vert justifié
THEN le statut affiché reste rouge (imposé par le calcul)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | PointHebdo > Cotations ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | POST /api/v1/projets/{id}/points-hebdo ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | cotation UNIQUE (point_hebdo_id, axe) ; migration versionnée et réversible |

## Réponses par défaut appliquées (sprint 4, à confirmer par le PO)

- Échelle vert, orange, rouge (libellés : sous contrôle, à surveiller, critique) ; tendance saisie (hausse, stable, baisse), jamais calculée.
- Seuil « consommé > budget révisé » évalué directement (`SeuilCritique`, commentaire `shortcut:`), en attendant `StatutCalcule` (US-016). Le seuil compte comme un axe rouge pour exiger la justification, et impose le rouge affiché.
- Les quatre cotations et le statut global sont obligatoires à l'enregistrement.

## Notes techniques

Le rouge imposé utilise StatutCalcule (US-016) ; avant le sprint 4, le seuil « consommé > budget révisé » est évalué directement.

## Écarts admis avec la maquette (écran, sprint 4)

Voir la section de même nom de US-011 (même écran). Spécifique aux cotations : l'échelle s'affiche en libellés « Sous contrôle, À surveiller, Critique » avec icône (cercle, triangle, losange) et bordure épaisse sur le choix coché, jamais par la couleur seule ; l'axe Budget n'est pas verrouillé par la dérive (la maquette indique « imposé par la dérive »), c'est le statut global affiché qui est imposé rouge au franchissement du seuil, avec un bandeau explicatif.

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
