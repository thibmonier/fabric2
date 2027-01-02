# US-068: Garder la dernière valeur connue quand une source est indisponible

## Métadonnées
- **ID**: US-068
- **EPIC**: EPIC-006
- **Sprint**: sprint-9-sources_fiche_projet
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Traçabilité
- **Implements**: FR-055
- **Dépend de**: US-023, US-067
- **Bloque**: -
- **Maquette de référence**: `fraicheur-sources.html`, `coque.html` ; bandeau « source indisponible » à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** continuer à travailler avec la dernière valeur connue d'une source indisponible, clairement signalée,
**afin** de ne pas perdre mes écrans quand un import échoue ou qu'un export n'arrive pas.

## Écarts admis avec la maquette

- Aucune maquette du bandeau « dernière valeur connue » : produite en TASK UX, à valider par le PO.
- Réponse par défaut à faire valider : une source est « indisponible » quand son dernier import a échoué ou qu'aucun import n'est arrivé depuis plus de 48 h ouvrées (seuil lu dans `seuil`) ; les écrans gardent les données du dernier import réussi et affichent « Valeurs au 08/01 à 06:00 : la source Float est indisponible » ; aucune valeur n'est recalculée ni inventée.

## Critères d'Acceptation

### CA-1 (nominal) : Import échoué après un import réussi
```gherkin
GIVEN un import Float réussi le 08/01 puis un import en échec le 09/01
WHEN le chef de projet ouvre la fiche d'un projet
THEN les affectations du 08/01 sont affichées avec le bandeau « Valeurs au 08/01 à 06:00 : la source Float est indisponible »
```

### CA-2 (nominal) : Avertissement par source
```gherkin
GIVEN Float indisponible et Everwin à jour
WHEN un écran utilise les deux sources
THEN seul le libellé de Float porte l'avertissement, et chaque source garde sa date
```

### CA-3 (nominal) : Retour à la normale
```gherkin
GIVEN une source indisponible
WHEN un import réussit
THEN l'avertissement disparaît sur tous les écrans à l'affichage suivant
```

### CA-4 (alternatif) : Aucune valeur connue
```gherkin
GIVEN une source qui n'a jamais livré de données
WHEN un écran en dépend
THEN il dit « Aucune donnée de Float importée » avec un lien vers l'écran Imports, jamais zéro
```

### CA-5 (nominal) : API
```gherkin
GIVEN la source indisponible
WHEN `GET /api/v1/fraicheur` est appelé
THEN la réponse porte `disponible: false`, la date de la dernière valeur connue et la raison, mêmes handler que l'écran
```

### CA-6 (erreur) : Aucun appel externe
```gherkin
GIVEN la suite de tests
WHEN elle simule une source indisponible
THEN aucun appel réseau réel n'est émis
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Application | Règle pure `SourceDisponible` (horloge injectée), `FraicheurSources` enrichi de `disponible` et `derniereValeurConnue` |
| UI (Twig / Live Components) | Bandeau commun de la coque et mention dans la liste des sources, clair, sombre, 375 px |
| API (API Platform) | `GET /api/v1/fraicheur` expose `disponible` et `derniereValeurConnue`, OpenAPI exporté |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

S'appuie sur `FraicheurSources` (US-023) et sur le statut des imports (`StatutImport`). Les données ne sont jamais supprimées par un import en échec : déjà garanti par la transaction de l'import, à prouver par test.
