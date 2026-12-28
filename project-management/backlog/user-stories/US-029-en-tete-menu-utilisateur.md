# US-029: En-tête et menu utilisateur

## Métadonnées
- **ID**: US-029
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
- **Dépend de**: US-026, US-027
- **Bloque**: US-031, US-037
- **Maquette de référence**: en-tête de toutes les maquettes ; menu utilisateur de US-026
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** utilisateur de l'application,
**je veux** un en-tête avec recherche, thème, mon identité et un menu utilisateur,
**afin** de accéder à mon compte et me déconnecter depuis n'importe quel écran.

## Écarts admis avec la maquette

- Mention de fraîcheur : « Données fictives » sans date d'import tant que US-023 n'est pas livrée.
- Menu utilisateur : `<details>` natif sans `role="menu"` ni `role="menuitem"` (la maquette les pose sur un panneau absolu) : un `role="menu"` imposerait la gestion des flèches ; ici Tab parcourt le lien et le bouton. Échap et le clic extérieur ferment, le focus revient au bouton.
- Le bouton du sélecteur de thème garde `title="Thème clair|sombre"` et `aria-pressed` (la maquette utilise des liens `aria-current`) : c'est un POST, pas une navigation.
- Rôle affiché avec le libellé de l'application (« Chef de projet »), pas celui de la maquette (« Cheffe de projet »).
- Cibles du sélecteur de thème à 44 px (la maquette : 36 px), pour la règle d'accessibilité du sprint.

## Critères d'Acceptation

### CA-1 (nominal) : En-tête complet
```gherkin
GIVEN un utilisateur connecté
WHEN j'affiche une page
THEN l'en-tête montre la recherche, « Données fictives », le sélecteur Clair/Sombre à icônes, mon avatar d'initiales, mon nom et mon rôle
```

### CA-2 (nominal) : Menu utilisateur
```gherkin
GIVEN l'en-tête
WHEN j'ouvre mon menu utilisateur
THEN j'y trouve « Mon compte » et « Se déconnecter », au clavier comme à la souris, Échap le ferme
```

### CA-3 (alternatif) : Recherche
```gherkin
GIVEN le champ de recherche
WHEN je cherche « portail »
THEN j'arrive sur la liste des projets filtrée
```

### CA-4 (erreur) : Déconnexion
```gherkin
GIVEN je choisis « Se déconnecter »
WHEN la page suivante s'affiche
THEN ma session est invalidée et je suis sur la connexion
```

### CA-5 (nominal) : Fidélité
```gherkin
GIVEN l'écran et sa maquette, en thème clair puis sombre
WHEN je les compare côte à côte
THEN seuls subsistent les écarts justifiés par la conception, listés dans cette fiche
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig Components / Stimulus) | Composant `Coque:Entete` ; menu en `<details>` + contrôleur Stimulus (Échap, focus) ; déconnexion en POST avec CSRF existant |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
