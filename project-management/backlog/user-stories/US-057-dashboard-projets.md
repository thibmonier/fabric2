# US-057: Dashboard Projets du directeur

## Métadonnées
- **ID**: US-057
- **EPIC**: EPIC-004
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-058
- **Dépend de**: US-003, US-006, US-008, US-046
- **Bloque**: US-058, US-059
- **Maquette de référence**: `dashboard-projets.html` (clair, 1 470 px) ; `dashboard-projets-sombre.html`, `dashboard-projets-mobile*.html` et les états à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** un dashboard Projets dans le menu, avec la santé, la dérive, la marge selon la dérive et la liste des projets actifs,
**afin** de voir quels projets dérivent et ce qu'ils coûtent.

## Écarts admis avec la maquette

- Hors périmètre, listés dans la fiche : bouton « Exporter en CSV » (FR-060) ; filtre « Site » (donnée absente).
- Entrée de menu (décision du PO, 01/01/2027) : les dashboards sont isolés des listes. Le menu du directeur et de l'administrateur regroupe « Dashboard projets », « Staffing et ressources » et « Finance » dans une section « Dashboards », distincte de la liste « Projets », qui reste intacte. Écart admis avec la maquette, qui montre « Projets » actif sur le dashboard.
- La marge selon la dérive et la marge finale sont masquées avec les coûts (`MasquageCouts`) : aucune valeur déduite (leçon de l'audit du sprint 7).
- Fixtures : le jeu fictif ne contient que des projets « forfait » et « régie » (seuls types connus de l'import) ; les types « Centre de services » et « Run / TMA » de la maquette n'apparaissent pas dans le filtre. Répartition de la démonstration : 3 critiques, 4 à surveiller, 5 sous contrôle (la maquette en montre 3 / 3 / 6), vérifiée par `DashboardProjetsDemoTest`.
- Le titre d'analyse de la maquette (« Les projets critiques passent sous 30 % de marge ») n'est pas repris : la règle n'existe pas dans le domaine, un titre neutre est affiché (aucun chiffre inventé).
- L'entrée « Alertes » du menu de la maquette relève d'une autre lane.
- Performance : 3 requêtes DBAL par lecture (≤ 5 exigé, `ProjetsDashboardLectureTest`), écran et API passent par `ConsulterDashboardProjetsHandler` (aucune formule dupliquée, ADR-012).
- Le nuage « marge selon la dérive » est un nouveau type du composant `Graphique` (aujourd'hui lignes, barres et colonnes).

## Critères d'Acceptation

### CA-1 (nominal) : Entrée du menu et écran
```gherkin
GIVEN un directeur connecté
WHEN il ouvre « Dashboard projets » depuis le menu latéral
THEN l'écran affiche le nombre de projets par santé, l'atterrissage total face au vendu avec la dérive, et la marge à terminaison face à la marge vendue
```

### CA-2 (nominal) : Dérive par projet
```gherkin
GIVEN douze projets actifs
WHEN l'écran s'affiche
THEN le graphique classe les projets par dérive décroissante avec le seuil de 10 % et chaque barre porte son libellé « projet : +12,5 %, 360 jours pour 320 vendus »
```

### CA-3 (nominal) : Marge selon la dérive
```gherkin
GIVEN les projets avec marge et dérive
WHEN l'écran s'affiche
THEN le nuage place chaque projet par dérive et marge à terminaison et le tableau de données équivalent est lisible sans JavaScript
```

### CA-4 (nominal) : Liste des projets actifs
```gherkin
GIVEN les projets actifs
WHEN l'écran s'affiche
THEN le tableau est trié par dérive avec vendu, consommé, reste, atterrissage, dérive, marge finale et prochain jalon, et chaque ligne renvoie à la fiche projet
```

### CA-5 (alternatif) : Coûts masqués
```gherkin
GIVEN les coûts masqués pour le profil
WHEN l'écran s'affiche
THEN la tuile de marge, le nuage et la colonne « Marge finale » sont absents, et ni total ni tri ne permettent de les déduire
```

### CA-6 (erreur) : Chef de projet
```gherkin
GIVEN un chef de projet connecté
WHEN il tente d'ouvrir `/dashboard/projets` ou `GET /api/v1/bu/projets`
THEN l'accès est refusé (403) et l'entrée n'apparaît pas dans son menu
```

### CA-7 (alternatif) : Aucun projet actif
```gherkin
GIVEN aucun projet actif
WHEN l'écran s'affiche
THEN chaque bloc dit « Aucun projet actif », jamais zéro
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Écran, tuiles, deux graphiques ECharts, tableau triable, thèmes clair et sombre, 375 px |
| API (API Platform) | `GET /api/v1/bu/projets` mêmes handler et voter (`BuVoter`) que l'écran, RFC 9457 |
| Statistiques | Lecture DBAL en lot, formules de `Derive`, `Atterrissage` et `MargeATerminaison` réutilisées |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Lecture seule en Statistiques, sur le modèle de `FinanceLecture` (US-048). Les chiffres sont ceux que l'accueil du directeur reprendra (US-059) : une seule source.

## Comparaison à la maquette

Comparaison (lane C) : `var/mobile/comparaison/s8-c/rapport.md`, 10 écrans comparés (Projets directeur clair et sombre, Projets administrateur marge masquée, Finance, Staffing, accueil), 0 non comparé ; axe-core 0 violation (clair, sombre, 375 px, menu ouvert).
