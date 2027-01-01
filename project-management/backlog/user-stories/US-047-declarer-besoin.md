# US-047: Déclarer un besoin de staffing sur un projet

## Métadonnées
- **ID**: US-047
- **EPIC**: EPIC-002
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-043, FR-006
- **Dépend de**: US-010, US-040
- **Bloque**: -
- **Maquette de référence**: `staffing-projet.html` et `staffing-projet-sombre.html` (lignes « Besoin à couvrir » et « Besoin non couvert ») ; formulaire de déclaration à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** déclarer un besoin de profil sur mon projet avec un nombre de jours par semaine, des dates et une certitude,
**afin** de alerter le staffing et voir le besoin non couvert sur le staffing du projet et sur l'écran du directeur.

## Écarts admis avec la maquette

- Maquettes `staffing-besoin*.html` validées par le PO (TASK-358). Écarts réalisés : la liste des profils vient des profils connus des collaborateurs (pas d'« UX / UI » tant qu'aucun collaborateur ne l'a) ; message de jours « de 0,5 à 5 » avec l'aide « par pas de 0,5 » ; la suppression passe par une confirmation « Supprimer / Garder » dans la ligne, sans fenêtre modale.
- Alignement sur la maquette après revue (lane F) : menu « Staffing » actif sous « Fiche projet » ; en-tête avec fil d'Ariane, « Staffing du <projet> », sous-titre et bouton « Déclarer un besoin » ; profils en libellés ; formulaire sur deux colonnes puis liste des besoins ; certitude en pastille neutre (■ ferme, ▨ probable en pointillé). Écarts restants : pas de bouton « Annuler » (le formulaire se vide à la déclaration), graphique du projet resté en barres horizontales (la maquette `staffing-besoin` n'en a pas).
- Le besoin non couvert d'un projet cumule les jours manquants sur toute la période du besoin, avec la même règle que l'écran du directeur (ADR-012) ; un besoin sans aucun lundi dans sa période se lit « Couvert » (`shortcut` dans le gestionnaire).
- Le module Projet ne lit plus la table `collaborateur` : le staffing passe par le port partagé `FichesCollaborateurs` (exception US-050 retirée du test d'architecture).
- Le besoin est déclaré, jamais déduit du reste à faire : aucune règle d'étalement du reste à faire sur les semaines n'est validée (réponse par défaut, à confirmer).

## Critères d'Acceptation

### CA-1 (nominal) : Déclarer un besoin
```gherkin
GIVEN un chef de projet sur le staffing de son projet
WHEN il déclare 3 jours par semaine de « Dév. back » du 18/01 au 12/02 avec la certitude « ferme »
THEN le besoin apparaît sur le staffing du projet et dans le besoin non couvert de l'écran du directeur
```

### CA-2 (erreur) : Champs obligatoires
```gherkin
GIVEN le formulaire de déclaration
WHEN le profil, le nombre de jours, les dates ou la certitude manquent, ou la fin précède le début
THEN la déclaration est refusée avec un message par champ
```

### CA-3 (erreur) : Projet hors périmètre
```gherkin
GIVEN un chef de projet qui n'est pas responsable du projet
WHEN il tente de déclarer un besoin par l'écran ou par l'API
THEN l'accès est refusé (403)
```

### CA-4 (alternatif) : Besoin couvert
```gherkin
GIVEN un besoin entièrement couvert par des affectations
WHEN le staffing du projet s'affiche
THEN « Besoin non couvert » indique 0 jour avec le libellé « Couvert », et le besoin sort de l'écran du directeur
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Formulaire de déclaration (Live Component), lignes « Besoin » du staffing du projet |
| API (API Platform) | `GET` et `POST /api/v1/projets/{id}/besoins`, mêmes handler et voter que l'écran, 422 RFC 9457 |
| Base de données | Table `besoin` (projet, profil, jours par semaine, du, au, certitude, déclaré par), migration réversible |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

FR-043 est classé hors prototype dans le PRD : le PO l'a retenu pour ce sprint avec l'écran du directeur, à confirmer dans le PRD (voir questions ouvertes du plan).
