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
- Correspondances : la liste tient (anomalies `identifiant_inconnu` ouvertes, même commande `EnregistrerCorrespondance`). Écarts restants : libellés de type au pluriel (« Clients ») et « Choisir un objet » au lieu de « Choisir un projet » ; pas de mention « Issus de l'import du … » ; une clé rattachée sort de la liste mais ses lignes ne sont appliquées qu'au rejeu de l'import (indiqué sous le tableau). Le formulaire de saisie libre est conservé sous la liste.
- En-tête de l'administrateur : sans recherche de projets (la maquette l'affiche), à la demande du compte rendu de démonstration.
- Accueil administrateur : badge « À traiter » sur « Identifiants à rattacher » (absent de la maquette, demandé par le CA-5) ; le compteur est le nombre de clés inconnues ouvertes, toutes importations confondues.
- Imports : en-tête de colonne « Reçu le » au lieu de « Date » ; colonne « Anomalies » sans lien « à rattacher ».
- Liste : colonnes élargies (Marge finale 10,5 %) ; le tableau garde son défilement horizontal dans la carte, comme la maquette.
- Nom d'affichage sans profil simulé : déduit du code (« sasha-cp » → « Sasha »), faute d'un nom dans les imports.

## Preuves

Comparaison navigateur (Chrome headless, 1280 px, clair et sombre capturés) sur l'aperçu du worker : imports, correspondances, accueil administrateur et liste comparés aux maquettes, écarts ci-dessus. axe-core : 0 violation sur tous les écrans, deux thèmes (`Tools/axe-audit.mjs`, corrigé pour la page de connexion actuelle). Non vérifié en navigateur : le nom du fichier choisi affiché par le contrôleur Stimulus `fichier`.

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
