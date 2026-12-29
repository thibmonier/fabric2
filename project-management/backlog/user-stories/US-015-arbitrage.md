# US-015: Demander un arbitrage et y répondre

## Métadonnées
- **ID**: US-015
- **EPIC**: EPIC-003
- **Sprint**: sprint-4-suivi_hebdo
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

## Réponses par défaut appliquées (sprint-goal.md)

- Notification du directeur sur son accueil seulement (pas d'e-mail) ; le chef de projet peut retirer une demande non tranchée.

## Écarts admis avec la maquette

- Le formulaire de demande n'a que deux champs d'option (A et B) ; le domaine et la table acceptent plus de deux options (CHECK ≥ 2).
- La carte KPI « Décisions attendues » montre le nombre de demandes ouvertes et, en puce, « N en retard » ou « Avant le jj/mm » (la maquette dit « 1 avant le 05/02 »).
- Les cartes de la fiche s'affichent à pleine largeur sous les blocs existants ; la demande d'arbitrage est visible du directeur en lecture seule (sans formulaire ni retrait).
- Le retrait d'une demande est aussi exposé par l'API (`POST /api/v1/arbitrages/{id}/retrait`), non prévu par la fiche.
- Comparaison faite en clair sur l'application (capture de l'accueil du directeur) ; le thème sombre n'a pas été comparé côte à côte.

## Notes techniques

Invariant dans le domaine et contrainte CHECK en base.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| TASK-178 | [DES] | Maquettes de l'arbitrage | - |
| TASK-179 | [DB] | Table arbitrage | 1h |
| TASK-180 | [BE] | Demander et trancher un arbitrage | 2,5h |
| TASK-181 | [BE] | API des arbitrages et voter | 1,5h |
| TASK-182 | [FE-WEB] | Formulaire DemandeArbitrage et arbitrage sur la fiche | 2,5h |
| TASK-183 | [FE-WEB] | Bloc arbitrages de l'accueil du directeur et réponse | 2,5h |
| TASK-184 | [TEST] | Behat arbitrage et parité écran/API | 2h |
| TASK-185 | [REV] | Revue DoD et fidélité US-015 | 1h |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

0/0 tasks complétées (0%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [x] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [x] Tests unitaires passent
- [x] Tests d'intégration passent (dont droits écran et API)
- [x] Documentation mise à jour (OpenAPI exporté)
