# US-021: Thème clair par défaut et thème sombre conservé

## Métadonnées
- **ID**: US-021
- **EPIC**: EPIC-005
- **Sprint**: sprint-1-walking_skeleton (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-023
- **Dépend de**: US-001
- **Bloque**: US-022
- **Spec Technique**: tech-spec § 5.2 (gestion d'état, design tokens) ; design/theme.css

## User Story

**En tant que** chef de projet (P-001),
**je veux** choisir entre le thème clair et le thème sombre,
**afin** de travailler confortablement.

## Conversation

- Les variables de design/theme.css sont-elles reprises telles quelles comme tokens ?
- Le choix est-il aussi exposé dans l'API ?

## Critères d'Acceptation

### CA-1 (nominal) : Clair par défaut
```gherkin
GIVEN un système en mode sombre
WHEN l'application s'ouvre la première fois
THEN elle est en thème clair
```

### CA-2 (alternatif) : Choix conservé
```gherkin
GIVEN j'ai choisi le thème sombre
WHEN je me reconnecte
THEN le thème sombre est appliqué dès le premier rendu, sans flash
```

### CA-3 (alternatif) : Par l'API
```gherkin
GIVEN une session ouverte
WHEN j'appelle PUT /api/v1/moi/preferences avec theme=sombre
THEN l'écran suivant est sombre
```

### CA-4 (erreur) : Valeur inconnue
```gherkin
GIVEN theme=violet
WHEN j'appelle PUT /api/v1/moi/preferences
THEN la réponse est 422
```

### CA-5 (erreur) : Contraste
```gherkin
GIVEN chaque thème
WHEN les contrôles d'accessibilité s'exécutent
THEN aucun contraste texte/fond n'est sous 4,5:1
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Sélecteur de thème dans la navigation ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | PUT /api/v1/moi/preferences, GET /api/v1/moi ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | preference_utilisateur ; migration versionnée et réversible |

## Notes techniques

axe-core en CI sur la coque.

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
