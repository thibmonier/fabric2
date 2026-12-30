# US-028: Barre latérale conforme aux maquettes

## Métadonnées
- **ID**: US-028
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-019, FR-023
- **Dépend de**: US-027
- **Bloque**: -
- **Maquette de référence**: `accueil-chef-de-projet.html`, `accueil-directeur.html` (nav 232 px)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** utilisateur de l'application,
**je veux** une barre latérale avec icônes et entrées adaptées à mon rôle,
**afin** de naviguer comme dans les maquettes.

## Écarts admis avec la maquette

- Entrées vers des écrans non livrés (Point hebdomadaire, Staffing, Finance) : absentes tant qu'ils n'existent pas, pas de lien mort.
- Imports et Correspondances (administrateur) : section sous un filet, absente des maquettes. Le filet est un mélange du jeton `--color-nav-text` (le jeton `--color-nav-border` se confond avec le fond de la barre en clair).
- Les entrées sont des `ul/li` (garde d'accessibilité) là où les maquettes posent des `<a>` directs ; « Fiche projet » n'est pas une entrée (on y arrive depuis la liste).
- Sous 800 px, les entrées se placent en ligne au-dessus du contenu (les maquettes n'en définissent pas le repli).
- Comparaison côte à côte dans un navigateur non faite par l'agent (certificat local de développement refusé) : fidélité vérifiée sur le CSS transposé de la maquette, à confirmer en revue visuelle.
- (Sprint 5) Directeur : pas d'entrées « Staffing et ressources » ni « Finance » (écrans non livrés, aucun lien mort). Chef de projet : « Fiche projet » et « Point hebdomadaire » ouvrent le dernier projet consulté (mémoire de session), sinon la liste des projets.

## Critères d'Acceptation

### CA-1 (nominal) : Menu du CP
```gherkin
GIVEN un CP connecté
WHEN j'affiche une page
THEN je vois Accueil et Projets avec leurs icônes, l'entrée active surlignée
```

### CA-2 (alternatif) : Menu de l'administrateur
```gherkin
GIVEN un administrateur
WHEN j'affiche une page
THEN Imports et Correspondances sont visibles ; pour un CP, ils ne le sont pas
```

### CA-3 (alternatif) : Fenêtre étroite
```gherkin
GIVEN une fenêtre de moins de 800 px
WHEN j'affiche une page
THEN le menu passe au-dessus du contenu et chaque cible fait au moins 44 px
```

### CA-4 (nominal) : Fidélité
```gherkin
GIVEN l'écran et sa maquette, en thème clair puis sombre
WHEN je les compare côte à côte
THEN seuls subsistent les écarts justifiés par la conception, listés dans cette fiche
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig Components) | Composant `Coque:Menu` (PHP, Security) ; `ul/li` conservés ; SVG inline |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
