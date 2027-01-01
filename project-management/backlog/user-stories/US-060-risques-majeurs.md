# US-060: Suivre au plus trois risques majeurs

## Métadonnées
- **ID**: US-060
- **EPIC**: EPIC-002
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-045
- **Dépend de**: US-040, US-014, US-013
- **Bloque**: -
- **Maquette de référence**: `fiche-projet*.html`, `point-hebdomadaire*.html` ; carte « Risques majeurs », formulaire et bandeau du point à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** suivre au plus trois risques majeurs sur mon projet, chacun avec une action, un responsable et une échéance,
**afin** de les traiter, et voir en tête du point hebdomadaire suivant toute action échue.

## Écarts admis avec la maquette

- Aucune maquette de risque : carte de la fiche, formulaire et bandeau des actions échues en tête du point hebdomadaire produits en TASK UX, à valider par le PO.
- Réponse par défaut : un risque = libellé, gravité (faible, moyenne, élevée), une action, son responsable et son échéance ; au plus trois risques ouverts par projet, un risque clos n'est plus compté.

## Critères d'Acceptation

### CA-1 (nominal) : Déclarer un risque
```gherkin
GIVEN un chef de projet sur la fiche de son projet
WHEN il déclare un risque avec libellé, gravité, action, responsable et échéance
THEN il apparaît dans la carte « Risques majeurs » avec son action et son échéance
```

### CA-2 (erreur) : Quatrième risque
```gherkin
GIVEN un projet qui porte trois risques ouverts
WHEN le chef de projet tente d'en déclarer un quatrième
THEN la déclaration est refusée avec le message « Trois risques majeurs au plus : clos ou modifie l'un d'eux », par l'écran comme par l'API (422)
```

### CA-3 (erreur) : Champs obligatoires
```gherkin
GIVEN le formulaire d'un risque
WHEN le libellé, la gravité, l'action, le responsable ou l'échéance manque
THEN la déclaration est refusée avec un message par champ
```

### CA-4 (nominal) : Action échue en tête du point
```gherkin
GIVEN un risque dont l'action est échue depuis le 02/01
WHEN le chef de projet ouvre le point hebdomadaire suivant
THEN un bandeau « Actions de risque échues » en tête du formulaire cite le risque, l'action et l'échéance, avant les autres sections
```

### CA-5 (nominal) : Clore un risque
```gherkin
GIVEN un risque ouvert
WHEN le chef de projet le clôt
THEN il sort de la carte, ne compte plus dans les trois, et n'apparaît plus en tête du point
```

### CA-6 (erreur) : Projet hors périmètre
```gherkin
GIVEN un chef de projet qui n'est pas responsable du projet
WHEN il tente de déclarer ou de clore un risque, par l'écran ou par l'API
THEN l'accès est refusé (403) ; le directeur les lit
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Carte et formulaire en Live Component sur la fiche projet, bandeau en tête de `PointHebdo`, clavier et lecteur d'écran, thèmes clair et sombre, 375 px |
| API (API Platform) | `GET` et `POST /api/v1/projets/{id}/risques`, `POST …/risques/{id}/cloture`, le point hebdomadaire à ouvrir expose `risquesEchus`, mêmes handlers et voter que l'écran, RFC 9457 |
| Base de données | Table `risque`, plafond de trois risques ouverts tenu dans une transaction verrouillant le projet, migration réversible |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Se distingue des notes-actions (US-014, `ActionEchue`) : le risque est un objet suivi, au plus trois par projet. Dates et ordre de tri relatifs à l'horloge injectée. Conflit probable sur `PointHebdo` et `JeuFictifFixtures`.
