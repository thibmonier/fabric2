# US-022: Graphiques ECharts lisibles avec tableau de données

## Métadonnées
- **ID**: US-022
- **EPIC**: EPIC-005
- **Sprint**: sprint-4-suivi_hebdo (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-024
- **Dépend de**: US-021
- **Bloque**: US-019
- **Spec Technique**: tech-spec § 5.2 (composant Graphique) ; technical-options (ECharts)

## User Story

**En tant que** directeur de La Fabrique (P-002),
**je veux** des graphiques lisibles,
**afin** de lire les tendances.

## Conversation

- Premier graphique de démonstration : tendance du consommé d'un projet ?
- Palette : reprendre celle des maquettes ?

## Critères d'Acceptation

### CA-1 (nominal) : Graphique clair
```gherkin
GIVEN le thème sombre
WHEN un graphique s'affiche
THEN il est clair par défaut
```

### CA-2 (alternatif) : Option sombre
```gherkin
GIVEN le thème sombre
WHEN j'active l'option graphiques sombres
THEN le graphique passe en sombre et le choix est conservé
```

### CA-3 (alternatif) : Tableau de données
```gherkin
GIVEN un graphique
WHEN je consulte sa version tableau
THEN toutes ses valeurs sont présentes dans un tableau accessible
```

### CA-4 (erreur) : Contraste du tracé
```gherkin
GIVEN chaque thème
WHEN les contrôles s'exécutent
THEN le contraste tracé/fond est ≥ 3:1
```

### CA-5 (erreur) : JavaScript indisponible
```gherkin
GIVEN un navigateur sans JavaScript
WHEN la page s'affiche
THEN le tableau de données reste lisible
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Composant Twig Graphique + contrôleur Stimulus ECharts (module ARIA) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | données servies par les endpoints existants (ex. /projets/{id}/indicateurs) ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | preference_utilisateur.theme_graphiques ; migration versionnée et réversible |

## Notes techniques

ECharts servi par AssetMapper, sans CDN (CSP).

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
