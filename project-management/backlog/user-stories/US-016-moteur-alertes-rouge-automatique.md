# US-016: Moteur d'alertes et rouge automatique

## Métadonnées
- **ID**: US-016
- **EPIC**: EPIC-004
- **Sprint**: sprint-5-alertes_accueils
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 8
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-016
- **Dépend de**: US-006, US-012
- **Bloque**: US-017, US-018
- **Spec Technique**: tech-spec § 5.1 (EvaluerRegles, StatutCalcule), § 6.3 ; ADR-003

## User Story

**En tant que** directeur de La Fabrique (P-002),
**je veux** qu'un projet passe en rouge dès qu'un seuil critique est franchi,
**afin** de ne rien manquer.

## Conversation

- Quelles règles du CDC §10 au prototype : dérive, marge, échéance, point manquant, RAF non actualisé, consommé > budget ?
- Une alerte se ferme-t-elle seule quand la cause disparaît ?

## Critères d'Acceptation

### CA-1 (nominal) : Rouge automatique
```gherkin
GIVEN un consommé supérieur au budget révisé
WHEN un import ou une saisie a lieu
THEN le projet passe rouge et remonte avec « Aucune analyse du chef de projet »
```

### CA-2 (alternatif) : Orange de dérive
```gherkin
GIVEN une dérive de 6 % du budget
WHEN les faits sont recalculés
THEN une alerte orange « dérive » est ouverte
```

### CA-3 (alternatif) : Clôture
```gherkin
GIVEN une alerte ouverte dont la cause disparaît
WHEN les faits sont recalculés
THEN l'alerte est close avec sa date
```

### CA-4 (erreur) : Saisie qui masquerait le rouge
```gherkin
GIVEN un projet rouge par seuil critique
WHEN le CP enregistre un statut vert justifié
THEN le statut affiché reste rouge
```

### CA-5 (erreur) : Échec du recalcul
```gherkin
GIVEN une erreur pendant le recalcul des faits
WHEN le message est traité
THEN il est réessayé puis placé en file d'échec, visible sur l'écran Imports, sans alerte fausse
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Statut (libellé + forme) sur la liste et la fiche ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | statut calculé exposé dans /projets et /alertes ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | alerte (index partiel ouvertes), seuil (historisé), fait_quotidien_projet.statut_calcule ; migration versionnée et réversible |

## Réponses retenues (sprint 5, validées par le PO le 2026-12-29)

- Règles : dérive (orange 5 %, rouge 10 %), consommé au-delà du budget révisé, échéance non facturée, point hebdomadaire manquant, reste à faire non actualisé ; pas d'alerte sur la marge. Tableau et seuils par défaut : [ADR-008](../../../docs/adr/ADR-008-moteur-alertes.md).
- Une alerte se ferme seule quand sa cause disparaît (date de clôture conservée).
- La santé calculée va dans la nouvelle colonne `sante_calculee` ; `statut_calcule` garde la complétude du fait.
- Seuils stockés en base, historisés, modifiables sans redéploiement (non validés par la finance).

## Écarts admis avec la maquette

- Tri de la liste par santé : non fait (la maquette ne le demande pas ; la liste reste triée par dérive).
- « Aucune analyse du chef de projet » : sous le badge dans la liste et dans le sous-titre de la fiche (la maquette de la fiche n'a pas de zone dédiée).
- Les projets jamais évalués gardent la pastille neutre « Santé non calculée » : jamais un vert par défaut.
- Seuils modifiables en base seulement : pas d'écran d'administration des seuils (hors périmètre du sprint).
- Revue visuelle clair/sombre par comparaison avec les maquettes : non faite dans un navigateur (voir le rapport de la lane).

## Notes techniques

Tests paramétrés sur le tableau des seuils du CDC §10. Messages idempotents.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 4` | - |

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
