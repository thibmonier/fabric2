# US-005: Rejouer un import sans créer de doublon

## Métadonnées
- **ID**: US-005
- **EPIC**: EPIC-001
- **Sprint**: sprint-1-walking_skeleton (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-021
- **Dépend de**: US-002
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 3.2 ; ADR-004 (étape 4) ; architecture/erd.md (contraintes)

## User Story

**En tant que** administrateur (P-004),
**je veux** rejouer un import déjà chargé ou corrigé,
**afin** de corriger une erreur sans fausser les chiffres.

## Conversation

- Un lot modifié doit-il remplacer les lignes absentes du nouveau lot (suppression) ou seulement mettre à jour ?
- Faut-il conserver l'historique des lots appliqués ?

## Critères d'Acceptation

### CA-1 (nominal) : Rejeu identique
```gherkin
GIVEN un import déjà appliqué
WHEN il est rejoué à l'identique
THEN le résultat est identique, sans doublon, et le lot est marqué « déjà appliqué »
```

### CA-2 (alternatif) : Lot corrigé
```gherkin
GIVEN un lot dont 2 lignes ont changé de valeur
WHEN il est importé
THEN seules ces 2 lignes sont mises à jour
```

### CA-3 (alternatif) : Rejeu après correspondance
```gherkin
GIVEN un lot avec anomalies corrigées
WHEN il est rejoué
THEN les lignes reliées sont ajoutées sans dupliquer les autres
```

### CA-4 (erreur) : Import concurrent
```gherkin
GIVEN un import en cours pour la même source
WHEN un second est déposé
THEN il est refusé (409)
```

### CA-5 (erreur) : Échec en cours d'application
```gherkin
GIVEN une erreur base de données au milieu d'un paquet
WHEN l'import s'exécute
THEN le paquet est annulé, l'import passe « rejeté » et aucune ligne partielle ne reste
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Bouton « Rejouer » sur l'écran de suivi d'import ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | POST /api/v1/imports (même fichier), GET /api/v1/imports/{id} ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | import UNIQUE (source_id, empreinte) ; upsert sur (source_id, cle_source) ; migration versionnée et réversible |

## Notes techniques

Empreinte SHA-256 du lot. Test d'intégration sur PostgreSQL réel.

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
