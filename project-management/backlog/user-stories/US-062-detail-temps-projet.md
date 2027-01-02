# US-062: Détail des temps par personne, profil, lot et semaine

## Métadonnées
- **ID**: US-062
- **EPIC**: EPIC-002
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-040
- **Dépend de**: US-002, US-006, US-010
- **Bloque**: -
- **Maquette de référence**: `fiche-projet*.html` (sous-écrans) ; écran « Détail des temps » à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** le détail des temps de mon projet par personne, profil, lot et semaine,
**afin** de expliquer le consommé et repérer les temps non saisis.

## Écarts admis avec la maquette

- Aucune maquette du détail des temps : produite en TASK UX, à valider par le PO.
- Les temps importés n'ont pas de statut de validation (aucune colonne dans `temps`) : réponse par défaut, seuls les temps non saisis (jours d'affectation ferme sans temps) sont signalés ; « non validés » est consigné en écart admis tant que la source ne fournit pas l'information.

## Critères d'Acceptation

### CA-1 (nominal) : Détail par personne
```gherkin
GIVEN un projet avec des temps sur huit semaines
WHEN le chef de projet ouvre « Temps » et choisit « par personne »
THEN chaque personne a une ligne, chaque semaine une colonne, et le total par ligne et par colonne est affiché
```

### CA-2 (nominal) : Autres découpages
```gherkin
GIVEN le même détail
WHEN il choisit « par profil » puis « par lot »
THEN le total général reste identique au consommé de la fiche projet
```

### CA-3 (nominal) : Temps non saisis signalés
```gherkin
GIVEN une personne affectée ferme trois jours la semaine du 22/12 sans aucun temps
WHEN le détail s'affiche
THEN la cellule porte « ◆ 3 j non saisis » en texte, jamais par la couleur seule, et la semaine compte un signalement
```

### CA-4 (alternatif) : Aucun temps
```gherkin
GIVEN un projet sans temps importé
WHEN le détail s'affiche
THEN l'écran dit « Aucun temps importé » avec la fraîcheur de la source, jamais zéro
```

### CA-5 (erreur) : Hors périmètre
```gherkin
GIVEN un chef de projet qui n'est pas responsable du projet
WHEN il ouvre le détail ou appelle `GET /api/v1/projets/{id}/temps`
THEN l'accès est refusé (403)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Sous-écran `/projets/{id}/temps`, choix du découpage et de la période par Live Component, tableau lisible sans JavaScript, 375 px |
| API (API Platform) | `GET /api/v1/projets/{id}/temps?decoupage=&du=&au=` mêmes handler et voter que l'écran, RFC 9457 |
| Base de données | Index `temps(projet_id, jour)` si `EXPLAIN` en montre le besoin |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Même mécanique que les sous-écrans existants (`SousEcransProjetController`). Aucun coût n'est affiché : pas de masquage à prévoir, mais les noms suivent `NomsCollaborateurs`.

## Réalisation sans écran (sprint 8, lane D)

Livré : `DetailTemps`, `DecoupageTemps`, `TempsNonSaisis` (Domain), lecture `DbalTempsDetailLecture` (deux requêtes groupées sur `temps` et `affectation`, plus une lecture des fiches par le port `FichesCollaborateurs`), `ConsulterTempsHandler`, `GET /api/v1/projets/{id}/temps?decoupage=&du=&au=` (droit `PROJET_VOIR`, RFC 9457), jeu fictif (une semaine d'affectation ferme sans temps sur PRJ-001). L'écran `/projets/{id}/temps` (TASK UX, FE-WEB, REV) attend la validation des maquettes par le PO.

Décisions de réalisation :
- Période par défaut : les huit dernières semaines complètes (la semaine en cours n'est pas finie). `du` est ramené au lundi, `au` au dimanche ; 52 semaines au plus (422 au-delà). Découpage dans une liste fermée : personne (défaut), profil, lot.
- Temps non saisis = pour une personne et une semaine passée, jours d'affectation ferme moins temps saisis sur le projet, s'ils sont positifs (même règle que « Temps saisis » de l'accueil, au niveau de la personne). La semaine en cours, les semaines à venir et le provisoire ne sont pas attendus. La cellule porte les jours non saisis et la semaine compte un signalement par personne concernée. Par lot, les affectations n'ont pas de lot : seuls les signalements de la semaine sont comptés.
- Écart admis : les temps « non validés » ne sont pas modélisés (aucune colonne de statut dans `temps`).
- Valeur absente = `null` (omise dans l'API), jamais zéro ; sans aucun temps, `vide` vaut vrai et il n'y a pas de total. La fraîcheur est la date de l'import abouti le plus récent, toutes sources.
- Total général = somme de tous les temps de la période, identique quel que soit le découpage (testé) et égal au consommé de la fiche quand la période couvre tous les temps.
- Index : `temps_projet_jour_idx (projet_id, jour)` existe déjà ; 100 000 lignes de temps se lisent en moins de 200 ms (test du groupe `performance`), aucune migration d'index.
- Aucun coût ni marge exposé : pas de masquage à prévoir (testé sur la réponse de l'API).

Non vérifié : l'affichage, la lisibilité sans JavaScript et à 375 px.

## Réalisation des écrans (sprint 8, lane F)

Livré : sous-écran `/projets/{id}/temps` (fil d'Ariane, lien « Voir le détail des temps » depuis la fiche) ; Live Component `DetailTempsLive` : découpage (personne, profil, lot) et période (jj/mm/aaaa) dans l'adresse (`url: true`), tableau `Tableau` lisible sans JavaScript (zone défilante atteignable au clavier), totaux de ligne, de semaine et général, temps non saisis dits en texte (« ◆ 3 j non saisis », « 1 non saisi » par semaine), « Aucun temps importé » avec la fraîcheur de la source, résumé d'erreurs focalisable. Même handler et même droit (`PROJET_VOIR`) que l'API ; aucun coût affiché. Tests : `features/projet/detail-temps.feature`.

Écarts admis avec la maquette :
- Les cartes « Par profil » et « Par lot » fixes, le découpage « Par semaine » (les semaines sont déjà les colonnes) et le bouton « Relancer les personnes » (hors périmètre) ne sont pas livrés : le découpage se choisit dans un seul tableau.
- Le tableau n'a pas les colonnes « Profil » et « Lot » à côté de chaque personne : le découpage par profil ou par lot donne ces regroupements.
- Les cartes de synthèse disent le total de la période et le nombre de semaines avec temps non saisis (pas « temps saisis de la semaine 2 ») ; « temps non validés » reste non modélisé.
- Non vérifié : le temps de réponse (< 2 s p95) n'est pas mesuré sur l'écran ; la lecture de 100 000 lignes est testée par la lane D (< 200 ms).
