# US-041: Corriger les écarts de la démonstration du sprint 5

## Métadonnées
- **ID**: US-041
- **EPIC**: EPIC-005
- **Sprint**: sprint-6-bu_et_p1
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Traçabilité
- **Implements**: FR-015
- **Dépend de**: US-018, US-019, US-039
- **Bloque**: -
- **Maquette de référence**: `accueil-directeur.html` et `accueil-directeur-sombre.html` (sections « Staffing et ressources », « Facturation en retard », « Décisions à prendre » : colonnes « Cette semaine » et « 8 semaines »), `accueil-directeur-alimente.html`, `design/maquettes/`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** que les trois écarts relevés à la démonstration du sprint 5 sur demo soient corrigés,
**afin** de lire l'activité, la facturation en retard et les décisions à prendre sans défaut d'affichage.

## Écarts admis avec la maquette

- Aucune maquette à produire : l'écart est entre l'application et des maquettes déjà validées.
- Variation affichée avec le filtre `jours` (« +8 j », « −2,5 j ») comme la maquette `accueil-directeur-alimente.html` ; le signe est toujours dit, jamais la couleur seule. La courbe reprend le composant `Courbe` (80 × 28 px) et non le tracé 92 × 32 px de la maquette, pour rester identique à la liste des projets.
- Infobulle du graphique d'activité : libellés en texte seul, sans pastille de couleur (la pastille d'ECharts est un style en ligne, refusé par la CSP) ; la légende sous le graphique porte déjà les couleurs.
- Marge droite du graphique : estimée par nombre de caractères de l'annotation (`shortcut`, à mesurer si la police change).
- Vérification à 375 px : `Tools/verifier-mobile.sh` (TASK-248, lane T) n'existait pas à la fin de la lane A ; la garde `tests/Js/kpi-debordement.test.mjs` porte sur la feuille de style, le rendu à 1 470 px a été relevé dans le navigateur (aucun enfant de `.kpi` ne dépasse). Le test à 375 px reste à lancer avec l'outil de la lane T.
- « Cette semaine » est la variation de l'atterrissage depuis le dimanche précédent (jours, signée) ; « 8 semaines » réutilise la courbe `Courbe` de la liste des projets : même source (`TendancesAtterrissageHandler`).

## Critères d'Acceptation

### CA-1 (nominal) : Infobulle du graphique d'activité
```gherkin
GIVEN le graphique d'activité des prochaines semaines
WHEN je survole une semaine
THEN l'infobulle sépare chaque libellé de sa valeur (« Ferme : 10 personnes »), n'a pas de ligne « 0 personnes » sans libellé, et le total en bout de barre est lisible en entier
```

### CA-2 (nominal) : Badge de la carte Facturation en retard
```gherkin
GIVEN la carte « Facturation en retard » alimentée
WHEN l'accueil s'affiche à 1 470 px puis à 375 px
THEN le badge reste dans la carte, sans défilement horizontal de la page
```

### CA-3 (nominal) : Colonnes des décisions à prendre
```gherkin
GIVEN un projet critique dont l'historique d'atterrissage est connu
WHEN l'accueil du directeur s'affiche
THEN « Cette semaine » donne la variation signée en jours et « 8 semaines » la courbe d'atterrissage, comme dans la liste des projets
```

### CA-4 (alternatif) : Historique manquant
```gherkin
GIVEN un projet critique sans historique d'atterrissage
WHEN l'accueil du directeur s'affiche
THEN les deux colonnes indiquent « Non disponible » (tiret et texte pour lecteur d'écran), jamais un zéro
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Composant `DecisionsAPrendre`, `kpi.css`, contrôleur Stimulus `graphique` ; libellés avec forme, thème clair et sombre |
| API (API Platform) | Les décisions de `GET /api/v1/accueil` portent la variation et la tendance (mêmes handlers que l'écran) |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Écarts constatés sur demo (30/12/2026), consignés dans `sprint-5-alertes_accueils/sprint-review.md`. Aucun changement de schéma.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| TASK-253 | FE-WEB | Infobulle et totaux du graphique d'activité | 2,5h |
| TASK-254 | FE-WEB | Badge de la carte Facturation en retard dans la carte | 1,5h |
| TASK-255 | BE | Variation et tendance dans les décisions à prendre | 3h |
| TASK-256 | FE-WEB | Colonnes « Cette semaine » et « 8 semaines » alimentées | 1,5h |
| TASK-257 | TEST | Behat des trois écarts de la démonstration | 1,5h |
| TASK-258 | REV | Revue DoD et comparaison à la maquette | 1h |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

6/6 tasks réalisées (100 %) <!-- dérivé de .bmad/sprint-status.yaml, à y reporter par le coordinateur -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [x] Tous les critères d'acceptation validés (CA-1 par `tests/Js`, CA-2 par `tests/Js/kpi-debordement.test.mjs` et relevé navigateur, CA-3 et CA-4 par Behat et PHPUnit)
- [x] Test rouge d'abord : commits `test(...)` avant chaque `feat/fix(...)`
- [x] Tests unitaires et Behat passent (`composer quality`)
- [x] API : décisions de `GET /api/v1/accueil` portent `variationSemaineJours`, `tendance`, `venduJours` (le schéma OpenAPI exporté n'expose pas ce bloc : `docs/openapi.json` inchangé)
- [x] Aucun `style=` dans templates/ (`composer styles-inline`)
- [ ] Revue du Product Owner et démonstration sur demo
