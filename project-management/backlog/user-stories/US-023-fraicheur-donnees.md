# US-023: Fraîcheur des données par source

## Métadonnées
- **ID**: US-023
- **EPIC**: EPIC-006
- **Sprint**: sprint-6-bu_et_p1
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Should
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-031
- **Dépend de**: US-002
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 1.5 (DernierImportParSource) ; architecture/api.md (sources/fraicheur)

## User Story

**En tant que** chef de projet (P-001),
**je veux** la date du dernier import de chaque source,
**afin** de juger les chiffres.

## Conversation

- Au-delà de combien de jours la fraîcheur est-elle signalée ?

## Critères d'Acceptation

### CA-1 (nominal) : Date affichée
```gherkin
GIVEN un import appliqué hier
WHEN un écran utilisant cette source s'affiche
THEN la date du dernier import est visible
```

### CA-2 (alternatif) : Plusieurs sources
```gherkin
GIVEN un écran utilisant deux sources
WHEN il s'affiche
THEN la date de chacune est visible
```

### CA-3 (alternatif) : Par l'API
```gherkin
GIVEN une session ouverte
WHEN j'appelle GET /api/v1/sources/fraicheur
THEN je reçois les mêmes dates
```

### CA-4 (erreur) : Jamais importée
```gherkin
GIVEN une source sans import
WHEN l'écran s'affiche
THEN la mention « aucun import » remplace la date
```

### CA-5 (erreur) : Import rejeté
```gherkin
GIVEN un dernier import rejeté
WHEN l'écran s'affiche
THEN la date affichée est celle du dernier import appliqué
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Mention de fraîcheur sur les écrans ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/sources/fraicheur ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | import (applique_le) ; migration versionnée et réversible |

## Notes techniques

Aucune note supplémentaire.

## Décisions du PO (sprint 6)

- Une source est « ancienne » au-delà de 2 jours ; le seuil est la ligne `source_ancienne` de la table `seuil`, modifiable sans redéploiement.
- Domaine, lecture et API faits (`FraicheurSources`, `GET /api/v1/sources/fraicheur`) ; la mention sur les écrans est faite (TASK-285, 286, 287).

## Écarts admis avec la maquette

Maquette `fraicheur-sources` (clair et sombre) : composant `Fraicheur` (Everwin, Float ; date, « ancienne (N jours) » en badge, « aucun import » en badge) sous le titre des accueils du chef de projet, de la liste et de la fiche projet, dans le bloc « Chiffres de la BU » de l'accueil du directeur et dans le détail d'un chiffre (Calcul > Sources). Les tuiles portent leur propre source quand elle manque ou qu'elle est ancienne.

- **En-tête de la coque** : la maquette y répète la mention ; l'en-tête garde « Données fictives · import du … » (dernier import tous types), inchangé : hors de la tâche, à décider avec le PO.
- **Accueil du directeur** : la mention est dans le bloc des chiffres (comme la maquette `chiffres-bu`) et non sous le titre de page.
- Sources affichées : `csv_everwin` (Everwin) et `float_api` (Float) ; l'export CSV Float n'est pas listé.
- État « À jour » : date seule, sans icône (la maquette montre une icône dans le tableau des états, pas dans les écrans).

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 5` | - |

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
