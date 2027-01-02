# US-064: Onglets de la fiche projet : Synthèse, Staffing, Temps, Point hebdomadaire, Échéancier

## Métadonnées
- **ID**: US-064
- **EPIC**: EPIC-002
- **Sprint**: sprint-9-sources_fiche_projet
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Traçabilité
- **Implements**: FR-002, FR-006, FR-007, FR-040
- **Dépend de**: US-040, US-061, US-062
- **Bloque**: -
- **Maquette de référence**: `fiche-projet*.html`, `staffing-projet*.html`, `fiche-projet-temps*.html`, `point-hebdomadaire*.html`, `echeancier-projet*.html`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** naviguer dans la fiche de mon projet par cinq onglets (Synthèse, Staffing, Temps, Point hebdomadaire, Échéancier),
**afin** de passer d'une vue du projet à l'autre sans revenir à la liste et savoir toujours où je suis.

## Écarts admis avec la maquette

- Le PO a décidé (02/01/2027) de passer aux onglets de la maquette : les boutons et le menu contextuel actuels sont remplacés.
- Réponse par défaut à faire valider : chaque onglet est une page à son adresse (`/projets/{id}`, `/staffing`, `/temps`, `/point-hebdomadaire`, `/echeancier`), pas un onglet dynamique ; le reste à faire, les notes et l'arbitrage restent des blocs de l'onglet Synthèse avec leurs liens. Les maquettes de la barre d'onglets à 375 px (défilante) et des onglets Point hebdomadaire et Échéancier sont à compléter (TASK UX).

## Critères d'Acceptation

### CA-1 (nominal) : Barre d'onglets
```gherkin
GIVEN un chef de projet sur la fiche de son projet
WHEN la page s'affiche
THEN cinq onglets sont visibles dans l'ordre Synthèse, Staffing, Temps, Point hebdomadaire, Échéancier, l'onglet courant est marqué en texte et par `aria-current`
```

### CA-2 (nominal) : Changer d'onglet
```gherkin
GIVEN l'onglet Synthèse
WHEN le chef de projet choisit « Temps »
THEN la page du détail des temps s'affiche sans recharger l'en-tête du projet (Turbo), l'adresse change et le bouton retour revient à l'onglet précédent
```

### CA-3 (nominal) : Clavier et lecteur d'écran
```gherkin
GIVEN la barre d'onglets
WHEN j'utilise Tab puis les flèches gauche et droite
THEN le focus passe d'un onglet à l'autre, Entrée l'ouvre, et le rôle `tablist` ou la navigation étiquetée est annoncé
```

### CA-4 (nominal) : Anciennes entrées remplacées
```gherkin
GIVEN la fiche projet
WHEN elle s'affiche
THEN les boutons « Voir le détail des temps », « Staffing » et le menu contextuel ont disparu au profit des onglets, et le fil d'Ariane nomme l'onglet
```

### CA-5 (alternatif) : À 375 px
```gherkin
GIVEN un écran à 375 px
WHEN la fiche s'affiche
THEN la barre d'onglets défile horizontalement dans sa zone, l'onglet courant reste visible, et la page ne défile pas horizontalement
```

### CA-6 (erreur) : Projet hors périmètre
```gherkin
GIVEN un chef de projet qui n'est pas responsable du projet
WHEN il ouvre l'adresse d'un onglet
THEN la réponse est 404, comme pour l'accueil de la fiche (US-065)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Composant `Onglets` (navigation étiquetée, `aria-current`, flèches au clavier par Stimulus existant), barre commune aux cinq pages, clair, sombre, 375 px |
| Routage | Cinq routes sous `/projets/{id}` ; redirections des anciennes adresses ; fil d'Ariane et menu latéral alignés |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Conflit probable : `SousEcransProjetController`, `templates/projets/voir.html.twig`, `staffing.html.twig`, `temps.html.twig`, `point_hebdo.html.twig`, `echeancier.html.twig`. Une seule lane. Les attributs `data-*` utilisés par les tests sont conservés.
