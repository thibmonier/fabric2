# US-069: Afficher les écarts entre sources

## Métadonnées
- **ID**: US-069
- **EPIC**: EPIC-006
- **Sprint**: sprint-9-sources_fiche_projet
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Traçabilité
- **Implements**: FR-056
- **Dépend de**: US-067, US-062, US-004
- **Bloque**: -
- **Maquette de référence**: `fraicheur-sources.html`, `correspondances.html` ; écran « Écarts entre sources » à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** administrateur de la plateforme,
**je veux** voir les écarts entre les sources, par exemple du temps planifié dans Float sans temps saisi,
**afin** de les corriger à la source ou les expliquer avant que le directeur les lise.

## Écarts admis avec la maquette

- Aucune maquette de l'écran des écarts : produite en TASK UX, à valider par le PO.
- Réponse par défaut à faire valider : deux écarts seulement, sur les semaines passées : « planifié sans temps saisi » (affectation ferme, 0 j de temps) et « temps saisi sans affectation » ; tolérance de 0,5 j par personne et par semaine (lue dans `seuil`) ; un écart = une personne, un projet, une semaine, les deux valeurs. Les écarts d'identifiants restent dans les anomalies d'import.

## Critères d'Acceptation

### CA-1 (nominal) : Planifié sans temps saisi
```gherkin
GIVEN une affectation ferme de 3 j la semaine du 22/12 sur le projet P et aucun temps saisi
WHEN l'administrateur ouvre « Écarts entre sources »
THEN une ligne dit « Float : 3 j planifiés, temps : 0 j » pour la personne, P et la semaine, avec la date de chaque source
```

### CA-2 (nominal) : Temps saisi sans affectation
```gherkin
GIVEN 2 j de temps saisis sans affectation sur P
WHEN l'écran s'affiche
THEN la ligne « Temps : 2 j saisis, Float : 0 j planifié » apparaît
```

### CA-3 (alternatif) : Sous la tolérance
```gherkin
GIVEN un écart de 0,25 j
WHEN l'écran s'affiche
THEN il n'est pas listé, et la tolérance est nommée dans l'en-tête de l'écran
```

### CA-4 (alternatif) : Aucun écart
```gherkin
GIVEN aucune différence
WHEN l'écran s'affiche
THEN il dit « Aucun écart entre les sources sur les 8 dernières semaines » avec la date du dernier import de chaque source
```

### CA-5 (erreur) : Droits
```gherkin
GIVEN un chef de projet
WHEN il ouvre l'écran ou appelle `GET /api/v1/integration/ecarts`
THEN la réponse est 404 ; le directeur et l'administrateur le lisent
```

### CA-6 (nominal) : Même chiffre que le détail des temps
```gherkin
GIVEN un projet
WHEN je compare ses écarts et les « ◆ j non saisis » du détail des temps (US-062)
THEN les jours non saisis sont identiques
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Application | Règle pure `EcartEntreSources` (tolérance, horloge injectée) réutilisant `TempsNonSaisis` |
| Infrastructure (DBAL) | Une lecture par famille d'écart, pas de sous-requête corrélée, `EXPLAIN` sur 100 000 lignes |
| UI (Twig / Live Components) | Écran `/imports/ecarts` (tableau, filtre par projet et par semaine), clair, sombre, 375 px |
| API (API Platform) | `GET /api/v1/integration/ecarts`, mêmes handler et voter que l'écran, RFC 9457 |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Suite logique de l'import CSV : les affectations viennent de Float (CSV), les temps d'un autre export. Les noms suivent `NomsCollaborateurs`. Aucun motif d'absence affiché.
