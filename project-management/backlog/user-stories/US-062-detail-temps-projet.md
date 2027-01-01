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
