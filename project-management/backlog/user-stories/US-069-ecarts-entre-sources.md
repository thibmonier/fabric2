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

- Maquette `ecarts-sources*` validée par le PO (sprint 9) et livrée.
- Réponse par défaut validée par le PO (02/01/2027) : deux écarts seulement, sur les semaines passées : « planifié sans temps saisi » (affectation ferme, 0 j de temps) et « temps saisi sans affectation » ; tolérance de 0,5 j par personne et par semaine (lue dans `seuil`) ; un écart = une personne, un projet, une semaine, les deux valeurs. Les écarts d'identifiants restent dans les anomalies d'import.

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
- Règles retenues (lane H) : « planifié sans temps » = jours fermes planifiés moins temps saisis, au-delà de 0,5 j (y compris un temps partiel : 4 j planifiés, 2 j saisis = écart 2 j, comme la maquette) ; « temps sans affectation » = temps saisis moins jours fermes planifiés, au-delà de 0,5 j. Un écart égal à la tolérance est ignoré. L'affectation provisoire ne compte pas ; la semaine courante et les suivantes non plus. Tolérance : table `seuil`, règle `ecart_sources` (migration `Version20270110070000`).
- `EcartEntreSources` ne réutilise pas `TempsNonSaisis` directement : Deptrac interdit à Integration de dépendre de Projet ; un test unitaire garde les deux règles alignées (CA-6) et un test d'intégration compare aux « ◆ j non saisis » du détail des temps.
- Filtre par projet : il propose les projets qui ont au moins un écart (pas de requête de plus) ; un identifiant valide sans écart donne la liste vide. Droit : directeur et administrateur, 404 pour le chef de projet (écran et API).
- Performance : trois requêtes (tolérance, une par famille) sans sous-requête corrélée, 24,6 ms pour les trois lectures sur 100 000 lignes de temps et 20 000 affectations ; plan de la famille « planifié sans temps » : agrégation du temps par `temps_jour_idx` (Bitmap Index Scan, 15 512 lignes de la fenêtre), agrégation des affectations par `affectation_semaine_idx`, jointure par hachage, 8,3 ms.
- Le jeu fictif (fixtures) planifie et saisit des temps sans les aligner : l'écran y liste plusieurs centaines d'écarts « temps sans affectation ». À ajuster avec le PO si la démonstration doit montrer la poignée d'écarts de la maquette.

## Comparaison à la maquette

Comparaison (lane H, sprint 9) : `ecarts-sources` (clair, sombre, mobile, aucun écart), rapport `var/mobile/comparaison/s9-h/rapport.md` ; `Tools/verifier-mobile.sh` à 375 et 1 470 px : 0 défaut.

Pré-clôture du sprint 9 (lane O) : rapport `var/mobile/comparaison/s9-o/rapport.md` sur `/imports/ecarts` avec le jeu fictif aligné.

| Élément de la maquette | Livré | Écart admis et raison |
|---|---|---|
| Jeu fictif de l'écran (5 planifiés sans temps, 3 temps sans affectation) | Oui : affectations passées alignées sur les temps, cinq et trois écarts volontaires | Décision du PO du 02/01/2027 : l'écran listait plus de 280 « temps sans affectation » ; libellé « plus qu’Everwin » corrigé |
| Fil d'Ariane Administration › Imports › Écarts entre sources | Oui | Pour le directeur (sans droit d'import), « Accueil » remplace « Administration » et « Imports » n'est pas un lien |
| Titre et pastille « Tolérance : 0,5 j » | Oui, lue dans `seuil` | Aucun |
| Bandeau « Deux sortes d'écart, au-delà de 0,5 j » | Oui | Bandeau d'attention (jaune) : le composant Bandeau n'a pas de variante neutre |
| Filtres Projet et Semaine | Oui, barre commune FiltresDashboard, dans l'adresse | Bouton « Filtrer » (lisible sans JavaScript) ; projets = ceux qui ont un écart |
| Liste « Planifié sans temps » (6 colonnes, dates d'import, pastille « Écart N j ») | Oui | Aucun |
| Liste « Temps sans affectation » | Oui | Aucun |
| Cartes à 375 px | Oui, tableau en cartes (composant existant) | Cartes du composant Tableau et non la liste `ul` de la maquette ; même contenu |
| État « Aucun écart entre les sources » avec dates de chaque source | Oui | Sans le rappel des filtres dans la carte (ils sont au-dessus) |
| Thème sombre | Oui | Aucun |
| Lien depuis Imports | Oui, « Voir les écarts entre sources » | Aucune entrée de menu (la maquette n'en montre pas) |
