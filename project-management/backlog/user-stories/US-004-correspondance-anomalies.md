# US-004: Correspondance des identifiants et traitement des anomalies

## Métadonnées
- **ID**: US-004
- **EPIC**: EPIC-001
- **Sprint**: sprint-1-walking_skeleton (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-020
- **Dépend de**: US-002
- **Bloque**: US-024
- **Spec Technique**: tech-spec § 5.1 ; ADR-004 (étape 3) ; architecture/erd.md (correspondance, anomalie)

## User Story

**En tant que** administrateur (P-004),
**je veux** relier les identifiants d'une personne, d'un client et d'un projet entre outils,
**afin** de rapprocher les sources.

## Conversation

- Une correspondance doit-elle être historisée (qui l'a créée, quand) ?
- Faut-il rejouer automatiquement les lignes en anomalie après correction ?

## Critères d'Acceptation

### CA-1 (nominal) : Identifiant inconnu signalé
```gherkin
GIVEN un import contenant un code collaborateur inconnu
WHEN l'import est contrôlé
THEN la ligne est signalée comme anomalie « identifiant_inconnu » et n'est pas appliquée
```

### CA-2 (alternatif) : Correction et rejeu
```gherkin
GIVEN une anomalie « identifiant_inconnu »
WHEN je relie la clé source à un collaborateur puis rejoue l'import
THEN la ligne est appliquée et l'anomalie passe « résolue »
```

### CA-3 (alternatif) : Correspondance réutilisée
```gherkin
GIVEN une correspondance déjà enregistrée
WHEN un nouvel import utilise la même clé
THEN la ligne est reliée sans anomalie
```

### CA-4 (erreur) : Cible inexistante
```gherkin
GIVEN une correspondance vers un identifiant interne qui n'existe pas
WHEN je l'enregistre
THEN elle est refusée (422)
```

### CA-5 (erreur) : Accès non administrateur
```gherkin
GIVEN le profil CP
WHEN il ouvre l'écran des correspondances ou GET /api/v1/correspondances
THEN la réponse est 403 dans les deux cas
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Écran Correspondances et liste des anomalies d'un import ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET/PUT /api/v1/correspondances, GET /api/v1/imports/{id}/anomalies ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | correspondance UNIQUE (source_id, type_objet, cle_source), anomalie ; migration versionnée et réversible |

## Notes techniques

ImportVoter. Les correspondances sont saisies par un humain : écran dès le lot 0.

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
