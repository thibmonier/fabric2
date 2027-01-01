# US-061: Confronter le staffing prévu et le reste à faire

## Métadonnées
- **ID**: US-061
- **EPIC**: EPIC-002
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-042
- **Dépend de**: US-010, US-006, US-047
- **Bloque**: -
- **Maquette de référence**: `staffing-projet*.html`, `fiche-projet*.html` ; carte « Staffing prévu et reste à faire » à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** confronter le staffing prévu au reste à faire de mon projet,
**afin** de connaître l'écart en jours et la date de fin qui en résulte.

## Écarts admis avec la maquette

- La maquette du staffing du projet ne confronte pas le reste à faire : carte produite en TASK UX, à valider par le PO.
- Réponse par défaut : écart = reste à faire − jours affectés (fermes et provisoires) à partir de la semaine courante ; date de fin = fin de la semaine où le cumul atteint le reste à faire, sinon « Non couvert : il manque X j » sans extrapolation.

## Critères d'Acceptation

### CA-1 (nominal) : Écart en jours
```gherkin
GIVEN un reste à faire de 146 j et 120 j affectés jusqu'à fin mars
WHEN le chef de projet ouvre le staffing du projet
THEN la carte affiche « Écart : 26 j non couverts »
```

### CA-2 (nominal) : Date de fin résultante
```gherkin
GIVEN un staffing dont le cumul atteint le reste à faire la semaine du 16/03
WHEN la carte s'affiche
THEN elle indique « Fin prévue : semaine du 16/03 » et l'écart avec la fin contractuelle en semaines
```

### CA-3 (alternatif) : Staffing insuffisant
```gherkin
GIVEN un staffing qui n'atteint jamais le reste à faire sur l'horizon importé
WHEN la carte s'affiche
THEN elle dit « Non couvert : il manque 26 j », sans date inventée
```

### CA-4 (alternatif) : Reste à faire absent
```gherkin
GIVEN un projet sans reste à faire saisi
WHEN la carte s'affiche
THEN elle dit « Reste à faire non saisi » avec un lien vers la saisie, jamais zéro
```

### CA-5 (nominal) : Provisoire distingué du ferme
```gherkin
GIVEN des affectations fermes et provisoires
WHEN la carte s'affiche
THEN l'écart est donné avec le ferme seul et avec le provisoire en plus, chacun nommé
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Carte sur le staffing du projet et rappel sur la fiche, texte pour lecteur d'écran |
| API (API Platform) | `GET /api/v1/projets/{id}/staffing` expose `ecartResteAFaire`, `dateFinResultante`, mêmes handler et voter que l'écran |
| Statistiques / Projet | Formule pure testée à 100 %, ajoutée à l'ADR-012 |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Réutilise `ConsulterStaffingHandler` (8 semaines) et `ResteAFaire`. Les affectations au-delà de 8 semaines sont lues jusqu'à 26 semaines pour la date de fin.
