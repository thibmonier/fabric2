# US-055: Accueil utile quand rien n'est en alerte

## Métadonnées
- **ID**: US-055
- **EPIC**: EPIC-004
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-050
- **Dépend de**: US-054, US-056
- **Bloque**: US-059
- **Maquette de référence**: `accueil-chef-de-projet*.html`, `accueil-directeur*.html` ; états « aucune alerte » à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** voir mes prochaines échéances et la date du dernier contrôle quand aucune alerte n'est ouverte,
**afin** de savoir que l'absence d'alerte est un vrai contrôle et non un système arrêté.

## Écarts admis avec la maquette

- La maquette de l'accueil n'a pas d'état « aucune alerte » avec les échéances : produit en TASK UX, à valider par le PO.
- Réponse par défaut : les cinq prochaines échéances des 30 jours (jalons, échéances de facturation, actions à échéance, point hebdomadaire), tous projets du périmètre confondus.
- Écrans livrés (lane E) : la carte « Prochaines échéances » se place sous la rangée Alertes / À faire (chef de projet), et à côté de la carte « Alertes » (directeur) ; pas de pastille « Contrôle à jour » (l'accueil ne porte pas l'état de retard, réservé à l'administrateur) ; la carte d'alertes du directeur avec alertes se limite au compte et au lien.

## Décisions appliquées (partie sans écran)

- Le point hebdomadaire manquant est une échéance datée du jeudi de la semaine (jour où l'alerte se déclenche), ou d'aujourd'hui si le jeudi est passé ; le directeur ne voit que jalons et facturations du portefeuille (CA-5).
- « Dernier contrôle » : le plus récent, quel que soit son résultat ; absent = `null`, jamais une date inventée (CA-4).

## Critères d'Acceptation

### CA-1 (nominal) : Prochaines échéances
```gherkin
GIVEN un chef de projet sans alerte ouverte et trois échéances dans les 30 jours
WHEN son accueil s'affiche
THEN la carte « Alertes » dit « Aucune alerte » et liste les trois échéances avec leur date et leur projet
```

### CA-2 (nominal) : Date du dernier contrôle
```gherkin
GIVEN un dernier contrôle des alertes terminé le 05/01 à 06:00
WHEN l'accueil s'affiche
THEN il indique « Dernier contrôle des alertes : le 05/01 à 06:00 »
```

### CA-3 (alternatif) : Aucune échéance
```gherkin
GIVEN aucune échéance dans les 30 jours
WHEN l'accueil s'affiche
THEN la carte dit « Aucune échéance dans les 30 jours » sans laisser un espace vide
```

### CA-4 (alternatif) : Contrôle jamais exécuté
```gherkin
GIVEN aucun contrôle enregistré
WHEN l'accueil s'affiche
THEN la mention dit « Aucun contrôle des alertes enregistré », jamais une date inventée
```

### CA-5 (nominal) : Accueil du directeur
```gherkin
GIVEN un directeur sans décision ni alerte
WHEN son accueil s'affiche
THEN il voit la même date de dernier contrôle et les échéances de facturation et de jalons du portefeuille
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Cartes « Alertes » des deux accueils, état vide enrichi, thèmes clair et sombre, 375 px |
| API (API Platform) | `GET /api/v1/accueil` expose `prochainesEcheances` et `dernierControle` |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Dépend de l'enregistrement des contrôles de l'US-056 (table `controle_alertes`). Réutilise `ProchainJalonHandler` et `ActionsDeLaSemaineHandler`.
