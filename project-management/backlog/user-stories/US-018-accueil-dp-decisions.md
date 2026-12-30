# US-018: Accueil du directeur : décisions à prendre

## Métadonnées
- **ID**: US-018
- **EPIC**: EPIC-004
- **Sprint**: sprint-5-alertes_accueils
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-015
- **Dépend de**: US-016, US-015
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 5.2 (DecisionsAPrendre) ; architecture/api.md (accueil)

## User Story

**En tant que** directeur de La Fabrique (P-002),
**je veux** chaque projet critique présenté comme une décision à prendre,
**afin** d'agir sans ouvrir le projet.

## Conversation

- Les arbitrages ouverts font-ils partie des décisions à prendre ?
- Combien de décisions au plus sur l'accueil ?

## Critères d'Acceptation

### CA-1 (nominal) : Décisions
```gherkin
GIVEN 3 projets critiques sur 12
WHEN l'accueil DP s'affiche
THEN chiffres, cause, options et échéance sont visibles pour chacun
```

### CA-2 (alternatif) : Projet sous contrôle
```gherkin
GIVEN un projet orange avec analyse du CP
WHEN l'accueil DP s'affiche
THEN il n'apparaît pas dans les décisions
```

### CA-3 (alternatif) : Arbitrage ouvert
```gherkin
GIVEN un arbitrage ouvert
WHEN l'accueil DP s'affiche
THEN il apparaît avec un accès direct à la réponse
```

### CA-4 (erreur) : Rouge sans analyse
```gherkin
GIVEN un projet rouge sans point hebdo
WHEN l'accueil DP s'affiche
THEN il apparaît avec « Aucune analyse du chef de projet »
```

### CA-5 (erreur) : Accès CP
```gherkin
GIVEN le profil CP
WHEN il appelle le bloc décisions de l'accueil DP
THEN il ne le reçoit pas (403 ou bloc absent) à l'écran comme dans l'API
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Accueil DP > DecisionsAPrendre ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/accueil (profil DP) ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | alerte, arbitrage, point_hebdo ; migration versionnée et réversible |

## Réponses retenues (PO, 2026-12-29)

- Un projet rouge est toujours une décision à prendre, analysé ou non ; un orange déjà analysé par le chef de projet (point de la semaine) reste dans « À surveiller ».
- Les arbitrages ouverts font partie des décisions ; un projet critique qui a un arbitrage ouvert porte sa question, ses options et son échéance (les autres arbitrages du projet sont des décisions à part).
- Pas de plafond de décisions sur l'accueil.

## Écarts admis avec la maquette

- Le bloc remplace le tableau « Projets » de l'accueil d'origine ; le titre de la page reste « N projets dans le portefeuille » (la maquette ajoute les alertes de staffing, hors périmètre).
- « Marge perdue » : hors périmètre (aucune story), ni dans les cartes ni dans le KPI ; aucun montant dans le bloc (US-008).
- « Cette semaine » et « 8 semaines » : sans donnée, état vide explicite « Non disponible » (aucun chiffre inventé).
- Options d'un projet analysé : le point hebdomadaire n'en porte pas ; la carte le dit. Seul un arbitrage ouvert apporte des options (libellé « Question » plutôt que « Cause »).
- Échéance : celle de l'arbitrage ; un projet sans arbitrage n'a pas d'échéance de décision (pastille « Analysé le jj/mm » ou « Sans analyse cette semaine »).
- Un rouge sans point n'a pas de cause affichée (ni alerte détaillée, pour tenir la limite de requêtes) ; « Demander l'analyse » ouvre la fiche du projet (aucune relance n'existe).
- « Répondre à l'arbitrage » mène à la réponse sur la même page (ancre vers « Décisions attendues », conservé) et non à l'écran dédié de la maquette ; « Analyser les projets » ouvre la liste des projets.
- Ligne « À relancer » : seulement les points hebdomadaires manquants des projets à surveiller ; les notes sans réponse ne sont pas comptées.
- Chaque projet du bloc porte la santé calculée : la carte « Décisions attendues » est maintenue dessous, avec les formulaires de réponse.
- (Sprint 5) Quatre cartes comme la maquette : décisions attendues, marge perdue à terminaison (calculée sur les projets critiques si les coûts sont visibles, sinon « Non calculée »), intercontrat, facturation en retard. Dérive et marge du portefeuille ne figurent plus que sur l'accueil du chef de projet.
- (Sprint 5) Marge perdue, facturation en retard et activité n'ont pas de bloc dédié dans `GET /api/v1/accueil` (la marge perdue y est ; les deux autres restent sur leurs routes).

## Notes techniques

Aucune note supplémentaire.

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
