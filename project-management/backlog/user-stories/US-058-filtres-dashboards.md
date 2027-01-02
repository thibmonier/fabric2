# US-058: Filtres sur chaque dashboard

## Métadonnées
- **ID**: US-058
- **EPIC**: EPIC-004
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-059
- **Dépend de**: US-046, US-048, US-057
- **Bloque**: US-059
- **Maquette de référence**: `dashboard-projets.html`, `dashboard-staffing*.html`, `dashboard-finance*.html` ; barre de filtres commune et état « aucun résultat » à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** filtrer chacun des trois dashboards et voir les totaux et les graphiques suivre le filtre,
**afin** de comparer un client, un type de projet ou un chef de projet.

## Écarts admis avec la maquette

- Filtres par écran (réponse par défaut) : Projets = santé, type, client, chef de projet ; Staffing = horizon, profil (existants), client, type de projet ; Finance = période, client, type (existants), chef de projet. Le filtre « Site » reste hors périmètre (donnée absente).
- Les filtres vivent dans l'adresse et ne sont pas mémorisés d'une visite à l'autre.
- Composant : un composant Twig (formulaire GET, navigation Turbo) et non un Live Component : le filtre passe par l'adresse, un aller-retour serveur par changement suffit. shortcut: pas de mise à jour sans recharger, à reprendre si le PO veut un filtrage instantané.
- Résumé : « 1 projet » au lieu de « 1 projet sur 12 » (le total non filtré exigerait une seconde lecture par écran) ; « 4 personnes » au lieu de « 4 personnes sur 31 ».
- Types : seuls « Forfait » et « Régie » sont proposés (types connus de l'import) ; « Centre de services » et « Run / TMA » de la maquette n'existent pas dans les données.
- Mobile : les filtres sont dans un bloc repliable (`details`), ouvert par défaut : le repli initial à 375 px de la maquette n'est pas reproduit sans JavaScript.
- Staffing : le client et le type ne gardent que les personnes affectées à ces projets, avec la seule charge de ces projets ; l'intercontrat et le TACE de l'entité restent ceux de l'entité entière (comme pour le profil, voir `ConsulterRessourcesHandler`).
- Décision du PO (01/01/2027) : « Site » reste hors périmètre ; aucune mémorisation du filtre.

## Critères d'Acceptation

### CA-1 (nominal) : Les totaux suivent le filtre
```gherkin
GIVEN le dashboard Projets filtré sur le client « Mutuelle Armor »
WHEN l'écran s'affiche
THEN les tuiles, les deux graphiques et le tableau ne portent que les projets de ce client
```

### CA-2 (nominal) : Filtres combinés
```gherkin
GIVEN le dashboard Finance
WHEN le directeur choisit la période « Trimestre », un client et un chef de projet
THEN les totaux, les graphiques et le tableau suivent les trois filtres et l'adresse de la page les conserve
```

### CA-3 (nominal) : Staffing par client
```gherkin
GIVEN l'écran « Staffing et ressources » filtré sur un client
WHEN il s'affiche
THEN la charge, la capacité, les besoins et les personnes à traiter ne portent que les affectations de ses projets
```

### CA-4 (alternatif) : Aucun résultat
```gherkin
GIVEN un filtre qui ne retient aucun projet
WHEN l'écran s'affiche
THEN chaque bloc dit « Aucun résultat pour ce filtre » avec un lien « Réinitialiser les filtres », jamais zéro
```

### CA-5 (erreur) : Valeur inconnue
```gherkin
GIVEN un paramètre de filtre hors de sa liste fermée
WHEN l'écran ou l'API est appelé
THEN la demande est refusée (422 RFC 9457 pour l'API, message sur l'écran)
```

### CA-6 (nominal) : Même filtre, même résultat
```gherkin
GIVEN un même filtre
WHEN l'écran et l'API sont lus
THEN les totaux et les séries sont identiques
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Barre de filtres commune (Live Component), résumé du filtre actif, lien de réinitialisation, clavier et lecteur d'écran |
| API (API Platform) | Paramètres `client`, `type`, `chefProjet`, `sante` sur les trois lectures, listes fermées, OpenAPI exporté |
| Statistiques | Filtres portés par `FiltresDashboard` (domaine), appliqués dans les requêtes DBAL, pas en mémoire |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Reprend `FiltresFinance` et le filtre d'horizon de `RessourcesController` : un seul type de filtre au lieu de trois. Conflit probable sur `FinanceController` et `RessourcesController` : une seule lane.

## Comparaison à la maquette

Comparaison (lane C) : les maquettes `filtres-dashboards*` et `filtres-aucun-resultat` ne se comparent pas par l'outil (leur chemin porte un paramètre `=`) ; l'état sans résultat est vérifié par Behat et axe-core (0 violation, clair et sombre).
