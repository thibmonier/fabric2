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
