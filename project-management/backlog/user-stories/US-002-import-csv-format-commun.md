# US-002: Import CSV au format commun (projets et temps)

## Métadonnées
- **ID**: US-002
- **EPIC**: EPIC-001
- **Sprint**: sprint-1-walking_skeleton (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 8
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-022
- **Dépend de**: US-001
- **Bloque**: US-003, US-004, US-005, US-010, US-023, US-024
- **Spec Technique**: tech-spec § 5.1 (ImporterLot), § 6.1 ; ADR-004 ; architecture/erd.md (import, temps, projet)

## User Story

**En tant que** administrateur (P-004),
**je veux** déposer un fichier CSV de projets et de temps au format commun,
**afin** d'alimenter le prototype sans API.

## Conversation

- Le format commun doit-il accepter le séparateur virgule en plus du point-virgule ?
- Quels types d'objets dans ce premier import : clients, projets, lots, collaborateurs, temps ?

## Critères d'Acceptation

### CA-1 (nominal) : Import valide
```gherkin
GIVEN un CSV de temps au format commun de 1 000 lignes
WHEN je le dépose
THEN l'import est traité en tâche de fond (202) puis passe « appliqué » et le consommé importé est visible en base
```

### CA-2 (alternatif) : Même résultat qu'un connecteur
```gherkin
GIVEN le même lot fourni par l'adaptateur CSV et par un adaptateur de test
WHEN les deux sont importés
THEN le LotImport et les données écrites sont identiques
```

### CA-3 (alternatif) : Suivi de l'import
```gherkin
GIVEN un import en cours
WHEN j'ouvre son écran de suivi
THEN je vois son statut, le nombre de lignes et les anomalies
```

### CA-4 (erreur) : Fichier invalide
```gherkin
GIVEN un fichier sans en-têtes attendus ou de plus de 10 Mo
WHEN je le dépose
THEN il est rejeté avec un message clair (422) et rien n'est écrit
```

### CA-5 (erreur) : Ligne invalide
```gherkin
GIVEN un CSV dont une ligne a une valeur négative de jours
WHEN il est importé
THEN la ligne devient une anomalie de type « valeur » et les autres lignes sont appliquées
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Écran Imports : dépôt de fichier, suivi d'import ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | POST /api/v1/imports (multipart), GET /api/v1/imports/{id} ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | source, import, temps, projet, client, lot, collaborateur ; UNIQUE (source_id, cle_source) ; migration versionnée et réversible |

## Notes techniques

Worker Messenger (transport Doctrine), traitement par paquets de 500, fichier supprimé après traitement. Format commun documenté avec un exemple par type.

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
