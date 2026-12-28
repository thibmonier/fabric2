# US-030: Composants de la charte

## Métadonnées
- **ID**: US-030
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-023
- **Dépend de**: US-027
- **Bloque**: US-031, US-032, US-035, US-036
- **Maquette de référence**: composants communs à toutes les maquettes
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** développeur des écrans,
**je veux** des composants Twig communs (carte, carte KPI, badge, tableau, bandeau, titre de page),
**afin** que chaque écran reprenne exactement les maquettes.

## Écarts admis avec la maquette

- Badge : le statut n'est jamais porté par la seule couleur (icône et texte) ; les icônes prennent `currentColor` au lieu d'un `fill` en dur.
- Classes des composants : `.panneau`, `.kpi`, `.badge`, `.table-donnees`, `.bandeau`, `.titre-page`. Les classes historiques `.carte`, `.tableau`, `.statut` restent pour les écrans non encore migrés (US-031 et suivantes).
- Le tableau n'impose pas de largeur minimale (la maquette fixe 1060 px en `style=`) : la zone défile horizontalement si besoin.
- Bandeau : variantes `attention` et `erreur` ajoutées (la maquette ne montre que le succès), mêmes jetons de statut.
- Contraste ≥ 4,5:1 mesuré par calcul WCAG sur les jetons (`ContrasteThemeTest`, deux thèmes) ; l'audit navigateur `Tools/axe-audit.mjs` n'a pas été rejoué par l'agent.

## Critères d'Acceptation

### CA-1 (nominal) : Badge
```gherkin
GIVEN un badge « Critique »
WHEN il s'affiche en clair puis en sombre
THEN il a texte, icône et fond critique, contraste mesuré ≥ 4,5:1
```

### CA-2 (alternatif) : KPI sans valeur
```gherkin
GIVEN une carte KPI sans valeur
WHEN elle s'affiche
THEN elle montre le libellé d'absence, jamais « 0 »
```

### CA-3 (alternatif) : Tableau triable
```gherkin
GIVEN un tableau avec une colonne triée
WHEN il s'affiche
THEN l'en-tête porte aria-sort et la flèche de la maquette
```

### CA-4 (erreur) : Bandeau annoncé
```gherkin
GIVEN un bandeau de confirmation
WHEN il apparaît
THEN il est annoncé (role=status)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig Components anonymes) | `Carte`, `CarteKpi`, `Badge`, `Tableau`, `ColonneTri`, `Bandeau`, `TitrePage` ; un fichier CSS chacun |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
