# US-017: Accueil du chef de projet : alertes classées et expliquées

## Métadonnées
- **ID**: US-017
- **EPIC**: EPIC-004
- **Sprint**: sprint-5-alertes_accueils
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 8
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-012, FR-013, FR-014
- **Dépend de**: US-016, US-001
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 5.2 (AlertesPrioritaires, DetailAlerte), § 8.1 ; architecture/api.md (accueil, alertes)

## User Story

**En tant que** chef de projet (P-001),
**je veux** arriver sur un accueil qui montre d'abord mes alertes,
**afin** d'agir sur l'essentiel.

## Conversation

- Quels autres blocs sur l'accueil CP : mes projets, points à remplir ?
- Le lien d'action ouvre-t-il directement la saisie concernée ?

## Critères d'Acceptation

### CA-1 (nominal) : Alertes classées
```gherkin
GIVEN 8 alertes sur mes projets
WHEN l'accueil s'affiche
THEN 5 alertes au plus sont visibles, triées par gravité puis ancienneté, avec un lien vers la liste complète
```

### CA-2 (alternatif) : Explication
```gherkin
GIVEN une alerte
WHEN je l'ouvre
THEN la règle, la valeur, le seuil et le lien vers l'action sont affichés
```

### CA-3 (alternatif) : Aucune alerte
```gherkin
GIVEN aucun projet en alerte
WHEN l'accueil s'affiche
THEN le message « Aucune alerte » est affiché
```

### CA-4 (erreur) : Performance
```gherkin
GIVEN le jeu fictif complet
WHEN l'accueil s'affiche
THEN il répond en moins de 2 s (p95) avec les alertes visibles sans défilement à 1 440 px
```

### CA-5 (erreur) : Alerte d'un autre projet
```gherkin
GIVEN le profil CP
WHEN il ouvre GET /api/v1/alertes/{id} d'un projet qui n'est pas le sien
THEN la réponse est 404 (sprint 5 : elle ne révèle pas l'existence de l'alerte ; le refus par défaut du voter reste 403 pour le reste)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Accueil CP > AlertesPrioritaires, DetailAlerte ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/accueil, GET /api/v1/alertes, GET /api/v1/alertes/{id} ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | alerte, fait_quotidien_projet ; cache applicatif étiqueté ; migration versionnée et réversible |

## Écarts admis avec la maquette

- Carte « À faire cette semaine » : points hebdomadaires, temps manquants et actions échues hors périmètre du sprint ; la carte garde son état vide justifié.
- Cartes « Facturé sur contrat » et « Temps saisis » : sans données, état vide explicite (aucun chiffre inventé).
- Règle de dérive : libellée « Dérive du budget » et calculée sur le budget **révisé** (la maquette dit « budget vendu »), conformément à l'ADR-008.
- Détail d'une alerte : pas de tableau d'évolution (aucun historique de valeur n'est conservé) ; « Depuis quand » donne la date d'ouverture, pas le changement de gravité.
- Liste des alertes : filtre d'ancienneté « 7 jours et plus » et « 30 jours et plus » seulement (pas de « moins de 7 jours ») ; filtres appliqués par un bouton « Filtrer », sans Live Component ; pas de pagination (100 alertes au plus, `shortcut` commenté).
- Ligne d'alerte : l'explication cite valeur, détail et seuil de la règle, sans le montant d'une échéance (masqué quand la marge l'est, US-008).
- Jeu fictif : le chef de projet de démonstration a 3 projets (la maquette en montre 4) ; les alertes sont celles que calculent les règles sur les données, pas le portrait exact de la maquette (TASK-224 non reproduit à l'identique).
- Performance (2 s, 15 requêtes SQL, visibilité à 1 440 px, axe-core) : non mesurées dans un navigateur ; l'accueil fait une requête pour les alertes et une pour leur total.
- (Sprint 5) « À faire cette semaine » : points hebdomadaires à remplir et actions échues des notes (14 derniers jours, aucune clôture d'action possible) ; les temps manquants restent absents.
- (Sprint 5) Liste des alertes en deux tableaux (ouvertes, closes avec cause de la clôture lue dans la règle) ; le filtre garde le bouton « Filtrer ». Détail : toujours sans tableau d'évolution (aucun historique de valeur) ; les boutons « Revoir le reste à faire » et « Demander un arbitrage » de la maquette ne sont pas repris (une seule action proposée par règle).
- (Sprint 5) La phrase d'explication de la dérive vient du Domain (lane G) et est normalisée à l'affichage (« ,00 » retiré).

## Notes techniques

Test de nombre de requêtes SQL (≤ 15 par page).

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 4` | - |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

0/0 tasks complétées (0%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [ ] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [ ] Tests unitaires passent
- [ ] Tests d'intégration passent (dont droits écran et API)
- [ ] Documentation mise à jour (OpenAPI exporté)
