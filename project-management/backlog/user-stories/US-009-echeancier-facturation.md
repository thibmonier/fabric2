# US-009: Échéancier et alerte de facturation

## Métadonnées
- **ID**: US-009
- **EPIC**: EPIC-002
- **Sprint**: sprint-4-suivi_hebdo (prévisionnel, reporté du sprint 2)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-005
- **Dépend de**: US-003
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 1.5 (Finance + Alertes) ; architecture/erd.md (echeance)

## User Story

**En tant que** chef de projet (P-001),
**je veux** suivre l'échéancier prévu, à facturer, facturé et encaissé,
**afin** de facturer à temps.

## Conversation

- Les échéances sont-elles importées (Everwin) ou saisies au prototype ?
- L'alerte est-elle visible avant le moteur d'alertes du sprint 4 ?

## Critères d'Acceptation

### CA-1 (nominal) : Échéancier affiché
```gherkin
GIVEN un projet avec 4 échéances importées
WHEN j'ouvre l'échéancier
THEN je vois pour chacune la date, le montant et le statut prévu, à facturer, facturé ou encaissé
```

### CA-2 (alternatif) : Orange à 5 jours
```gherkin
GIVEN une échéance dépassée de 6 jours non facturée
WHEN le statut est recalculé
THEN une alerte orange « échéance non facturée » est créée
```

### CA-3 (alternatif) : Rouge à 15 jours
```gherkin
GIVEN une échéance dépassée de 16 jours non facturée
WHEN le statut est recalculé
THEN l'alerte passe rouge
```

### CA-4 (erreur) : Échéance facturée
```gherkin
GIVEN une échéance dépassée mais facturée
WHEN le statut est recalculé
THEN aucune alerte n'est créée et une alerte existante est close
```

### CA-5 (erreur) : Import d'échéance incohérent
```gherkin
GIVEN une échéance encaissée sans date de facturation
WHEN elle est importée
THEN la ligne devient une anomalie et n'est pas appliquée
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | FicheProjet > Echeancier ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/projets/{id}/echeances ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | echeance, alerte, seuil ; migration versionnée et réversible |

## Notes techniques

Règle EcheanceNonFacturee (seuils 5 et 15 jours, CDC §10) ; Horloge injectée pour les tests.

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
