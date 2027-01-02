# US-066: Corriger les écarts de la démonstration du sprint 8

## Métadonnées
- **ID**: US-066
- **EPIC**: EPIC-004
- **Sprint**: sprint-9-sources_fiche_projet
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Traçabilité
- **Implements**: FR-058, FR-059, FR-040, FR-049
- **Dépend de**: US-057, US-058, US-062, US-054
- **Bloque**: -
- **Maquette de référence**: `dashboard-projets*.html`, `filtres-dashboards.html`, `fiche-projet-temps*.html`, `accueil-chef-de-projet*.html`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique et chef de projet,
**je veux** que les messages de filtre, le nuage, le tableau des projets, le détail des temps et l'action échue disent clairement ce qu'ils montrent,
**afin** de lire sans interpréter des codes techniques ni des chiffres manquants.

## Écarts admis avec la maquette

- Aucune maquette à produire : l'écart est entre l'application et des maquettes déjà validées.
- Écart 2 : réponse par défaut, la légende du nuage nomme les projets absents et pourquoi (« 4 projets sans marge ou sans dérive connue »), avec leur liste sous le nuage.

## Critères d'Acceptation

### CA-1 (nominal) : Libellés dans « Filtre ignoré »
```gherkin
GIVEN `?sante=inconnue` ou une valeur valide ignorée
WHEN le dashboard Projets s'affiche
THEN le message cite les libellés (« À surveiller », « Sous contrôle ») et jamais `a_surveiller` ni `sous_controle`
```

### CA-2 (nominal) : Nuage : 8 projets sur 12
```gherkin
GIVEN douze projets dont quatre sans marge ou sans dérive
WHEN le nuage s'affiche
THEN la légende dit « 8 projets sur 12 » et nomme les quatre absents avec la raison
```

### CA-3 (nominal) : Colonne « Marge finale » sur une ligne
```gherkin
GIVEN le tableau des projets à 1 470 px
WHEN il s'affiche
THEN chaque cellule de « Marge finale » tient sur une ligne (« 27,9 % · vendue 34,1 % » ou deux lignes voulues par la maquette) sans retour à la ligne parasite
```

### CA-4 (nominal) : « Par lot » avec les autres choix
```gherkin
GIVEN l'écran Temps à 1 470 px et à 375 px
WHEN il s'affiche
THEN « Par personne », « Par profil » et « Par lot » sont sur la même ligne, ou se replient ensemble en liste déroulante
```

### CA-5 (nominal) : Action échue issue d'une note
```gherkin
GIVEN une action échue qui vient d'une note
WHEN le chef de projet la sélectionne dans « À faire cette semaine »
THEN il arrive sur le fil de notes à l'action concernée, avec la mention « Action issue d'une note du 12/01 », et non sur la carte des risques
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Gabarits du dashboard Projets, de l'écran Temps et de l'accueil du chef de projet |
| API (API Platform) | Aucun changement de contrat, sauf la liste des projets absents du nuage (`horsNuage`) sur `GET /api/v1/bu/projets` |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Les cinq écarts de `sprint-8-alertes_dashboards/sprint-review.md` (Démonstration). Aucun changement de schéma. Écart 4 dans la même lane que les onglets (même gabarit `temps.html.twig`).
