# US-056: Surveiller le mécanisme d'alerte

## Métadonnées
- **ID**: US-056
- **EPIC**: EPIC-004
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-052
- **Dépend de**: US-016
- **Bloque**: US-055
- **Maquette de référence**: `accueil-administrateur*.html` ; bandeau « contrôle en retard » à produire (TASK UX de l'US-055)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** administrateur de la plateforme,
**je veux** être prévenu si aucun contrôle des alertes n'a eu lieu depuis 24 heures,
**afin** de garantir que l'absence d'alerte ne cache pas un arrêt du contrôle.

## Écarts admis avec la maquette

- Le bandeau n'existe pas sur la maquette de l'accueil de l'administrateur : produit avec l'état « aucune alerte » (TASK UX de l'US-055).
- Aujourd'hui les alertes ne sont recalculées qu'à l'import ou à une saisie : un contrôle périodique (toutes les heures) est ajouté ; sans lui, la surveillance à 24 h n'aurait pas de sens.
- Écran livré (lane E) : bandeau seul ; pas de tuile « Contrôle des alertes » ni de lien « Voir l'état du contrôle » (l'état est exposé par `GET /api/v1/alertes/controle`).

## Décisions appliquées (partie sans écran, ADR-013)

- Contrôle toutes les heures dans le planning `default` (regroupé par `PlanningDefaut`, un seul fournisseur par planning) ; worker : `php bin/console messenger:consume async scheduler_default --time-limit=3600 --memory-limit=256M`. À vérifier sur demo.
- Retard : dernier contrôle `reussi` âgé de 24 h ou plus (23 h 59 = à jour) ; un contrôle `partiel` ou `echec` ne compte pas ; journal `critical` à chaque lecture de l'état en retard. Droit `CONTROLE_ALERTES_VOIR` : directeur et administrateur.

## Critères d'Acceptation

### CA-1 (nominal) : Contrôle périodique enregistré
```gherkin
GIVEN le planificateur actif
WHEN l'heure du contrôle arrive
THEN tous les projets sont évalués et une ligne est enregistrée avec le début, la fin, le nombre de projets et le résultat
```

### CA-2 (nominal) : Contrôle en retard
```gherkin
GIVEN un dernier contrôle réussi il y a 25 heures
WHEN l'administrateur ouvre son accueil
THEN un bandeau « Aucun contrôle des alertes depuis 25 h » s'affiche avec la date du dernier contrôle, et une ligne critique est journalisée
```

### CA-3 (nominal) : Contrôle à jour
```gherkin
GIVEN un dernier contrôle réussi il y a 2 heures
WHEN l'administrateur ouvre son accueil
THEN aucun bandeau ne s'affiche
```

### CA-4 (alternatif) : Contrôle en échec
```gherkin
GIVEN un contrôle dont l'évaluation d'un projet échoue
WHEN il se termine
THEN les autres projets sont évalués, le contrôle est enregistré « partiel » avec le nombre d'échecs, et il ne compte pas comme réussi pour la surveillance
```

### CA-5 (erreur) : Accès à l'état du contrôle
```gherkin
GIVEN un chef de projet
WHEN il appelle `GET /api/v1/alertes/controle`
THEN l'accès est refusé (403) ; le directeur et l'administrateur le lisent
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Application | Handler de contrôle de tous les projets (réutilise `EvaluerReglesProjetHandler`), règle pure `ControleEnRetard` avec l'horloge injectée |
| Infrastructure | Planification `every 1 hour` comme `PlanningImports`, journal `critical` sans donnée personnelle |
| API (API Platform) | `GET /api/v1/alertes/controle` (dernier contrôle, en retard ou non), mêmes handler et voter que l'écran |
| Base de données | Table `controle_alertes`, migration réversible |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

ADR-013 à écrire en premier. Exige un worker `messenger:consume scheduler_default` en exploitation (ADR-011, déjà requis pour l'import de 06:00) : à vérifier sur demo.
