# US-013: Confiance dans le prochain jalon et dérive de date

## Métadonnées
- **ID**: US-013
- **EPIC**: EPIC-003
- **Sprint**: sprint-4-suivi_hebdo
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-009
- **Dépend de**: US-011
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 1.5 ; architecture/erd.md (jalon, point_hebdo.confiance_jalon)

## User Story

**En tant que** chef de projet (P-001),
**je veux** indiquer ma confiance dans le prochain jalon, de 1 à 5,
**afin** d'alerter tôt.

## Conversation

- Qui peut modifier la date d'un jalon : CP seul ?
- Faut-il une alerte sur une confiance ≤ 2 ?

## Critères d'Acceptation

### CA-1 (nominal) : Dérive de date
```gherkin
GIVEN un jalon passé du 15 au 22 janvier
WHEN le point est enregistré
THEN une dérive de 7 jours depuis la semaine précédente est calculée et affichée
```

### CA-2 (alternatif) : Date inchangée
```gherkin
GIVEN un jalon sans changement
WHEN le point est enregistré
THEN la dérive vaut 0 jour
```

### CA-3 (alternatif) : Confiance reprise
```gherkin
GIVEN une confiance de 3 la semaine précédente
WHEN j'ouvre le nouveau point
THEN la valeur 3 est préremplie
```

### CA-4 (erreur) : Confiance hors bornes
```gherkin
GIVEN une confiance de 0 ou 6
WHEN je l'enregistre
THEN elle est refusée (422)
```

### CA-5 (erreur) : Projet sans jalon
```gherkin
GIVEN un projet sans prochain jalon
WHEN j'ouvre le point
THEN le champ confiance est désactivé avec l'explication « aucun jalon à venir »
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | PointHebdo > Jalon ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | POST /api/v1/projets/{id}/points-hebdo ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | jalon (date_prevue, date_precedente), point_hebdo.confiance_jalon CHECK 1..5 ; migration versionnée et réversible |

## Réponses par défaut appliquées (sprint 4, à confirmer par le PO)

- Le chef de projet modifie la date du prochain jalon depuis le point (`dateJalon`) ; pas d'alerte sur une confiance ≤ 2 (moteur d'alertes au sprint 5).
- Prochain jalon = le premier jalon du projet à la date du lundi de la semaine ou après. La dérive se mesure depuis le point précédent s'il suivait le même jalon (0 sinon), positive quand le jalon recule.
- Aucune story du sprint ne crée de jalons : la table `jalon` est alimentée par les tests et le jeu de démonstration (l'import des jalons n'est pas planifié).

## Notes techniques

Le décalage du jalon suit l'enregistrement du point sans transaction commune (`shortcut:` dans le handler).

## Écarts admis avec la maquette (écran, sprint 4)

Voir la section de même nom de US-011 (même écran). Spécifique au jalon : la confiance est une échelle de cinq choix radio de 44 px ; la dérive s'affiche en jours (« 0 jour, date inchangée ») et se met à jour à la saisie de la date ; sans jalon à venir, le groupe est désactivé avec « aucun jalon à venir ».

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
