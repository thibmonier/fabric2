# US-015: Demander un arbitrage et y répondre

## Métadonnées
- **ID**: US-015
- **EPIC**: EPIC-003
- **Sprint**: sprint-3-suivi_hebdo (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-011
- **Dépend de**: US-003
- **Bloque**: US-018
- **Spec Technique**: tech-spec § 6.3 (ArbitrageDemande) ; architecture/api.md (arbitrages) ; erd.md (arbitrage)

## User Story

**En tant que** chef de projet (P-001),
**je veux** demander un arbitrage,
**afin** d'obtenir une décision datée.

## Conversation

- La notification du DP se limite-t-elle à l'accueil au prototype (pas d'e-mail) ?
- Un arbitrage peut-il être retiré par le CP ?

## Critères d'Acceptation

### CA-1 (nominal) : Demande complète
```gherkin
GIVEN une cause, deux options et une échéance
WHEN je soumets la demande
THEN elle est enregistrée « ouverte » et le DP la voit sur son accueil
```

### CA-2 (alternatif) : Réponse du DP
```gherkin
GIVEN une demande ouverte
WHEN le DP choisit une option et répond
THEN la demande passe « tranchée » avec la réponse, l'auteur et la date
```

### CA-3 (alternatif) : Demande en attente
```gherkin
GIVEN une demande sans réponse
WHEN son échéance est dépassée
THEN elle reste ouverte et est signalée en retard
```

### CA-4 (erreur) : Demande incomplète
```gherkin
GIVEN une demande sans cause, sans options ou sans échéance
WHEN je la soumets
THEN elle est refusée (422) avec un message par champ manquant
```

### CA-5 (erreur) : Réponse par un CP
```gherkin
GIVEN le profil CP
WHEN il tente de répondre à un arbitrage
THEN la réponse est 403 à l'écran et dans l'API
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | DemandeArbitrage ; bloc arbitrages de l'accueil DP ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | POST /api/v1/projets/{id}/arbitrages, POST /api/v1/arbitrages/{id}/reponse ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | arbitrage (CHECK cause, options ≥ 2, échéance) ; migration versionnée et réversible |

## Notes techniques

Invariant dans le domaine et contrainte CHECK en base.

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
