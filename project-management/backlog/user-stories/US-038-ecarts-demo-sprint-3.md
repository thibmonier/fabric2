# US-038: Corriger les écarts de la démonstration du sprint 3

## Métadonnées
- **ID**: US-038
- **EPIC**: EPIC-005
- **Sprint**: sprint-4-suivi_hebdo
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Traçabilité
- **Implements**: FR-023
- **Dépend de**: -
- **Bloque**: -
- **Maquette de référence**: `imports.html`, `correspondances.html`, `liste-projets.html`, `accueil-administrateur.html` et leurs variantes sombres, `design/maquettes/`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** utilisateur de l'application (chef de projet, directeur, administrateur),
**je veux** que les écrans imports, correspondances, en-tête, liste des projets et accueil administrateur suivent leur maquette,
**afin** de ne plus voir d'écart visible entre les maquettes et l'application.

## Écarts admis avec la maquette

- Mention de fraîcheur : l'heure du dernier import n'est affichée que s'il en existe un ; sinon « Données fictives ».
- Correspondances : si la liste des identifiants inconnus avec « Rattacher » par ligne ne tient pas dans la story, l'écart reste consigné ici.

## Critères d'Acceptation

### CA-1 (nominal) : Imports conformes
```gherkin
GIVEN l'écran des imports
WHEN je l'affiche
THEN le champ fichier est un bouton « Parcourir » en français et la colonne « Fichier » de la maquette est présente
```

### CA-2 (nominal) : Correspondances conformes
```gherkin
GIVEN l'écran des correspondances
WHEN je l'affiche
THEN les identifiants inconnus sont listés avec « Rattacher » par ligne et les libellés ne sont pas décalés par leur texte d'aide
```

### CA-3 (alternatif) : En-tête
```gherkin
GIVEN un import terminé
WHEN j'affiche une page
THEN l'en-tête indique l'heure du dernier import ; l'administrateur n'y voit pas la recherche de projets
```

### CA-4 (alternatif) : Liste des projets
```gherkin
GIVEN la liste des projets
WHEN j'affiche la colonne « Marge finale »
THEN chaque valeur tient sur une ligne, et un chef de projet sans profil simulé est affiché par son nom, pas par son code
```

### CA-5 (nominal) : Accueil administrateur
```gherkin
GIVEN l'accueil administrateur
WHEN je l'affiche
THEN la section « Identifiants à rattacher » montre un badge de statut et une flèche sur les boutons, comme la maquette
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Stimulus) | Gabarits `templates/imports/`, `templates/accueil/administrateur.html.twig`, composants `Coque:Entete`, `Badge`, `Tableau` ; aucun `style=` |
| Application | Date du dernier import exposée à l'en-tête (requête existante de Integration) |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Reprend les 5 écarts de `sprint-3-alignement_maquettes/sprint-review.md`. Les phrases Behat sont préfixées par écran (action 3 de la rétro du sprint 3).
