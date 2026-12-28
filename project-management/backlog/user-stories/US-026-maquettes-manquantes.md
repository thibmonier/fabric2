# US-026: Compléter les maquettes manquantes dans la charte

## Métadonnées
- **ID**: US-026
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-023
- **Dépend de**: -
- **Bloque**: US-029, US-032, US-036, US-037
- **Maquette de référence**: Artifact « Maquettes v0 » (canvas R24xf4PKSbAeMUfLWfeaLj) ; copies exportées dans `design/maquettes/`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet (P-001), directeur (P-002) et administrateur (P-004),
**je veux** des maquettes pour les écrans qui n'en ont pas encore,
**afin** que chaque écran livré suive la même charte.

## Écarts admis avec la maquette

- Aucun : la story produit les maquettes de référence.

## Critères d'Acceptation

### CA-1 (nominal) : Écrans ajoutés
```gherkin
GIVEN le canvas de maquettes
WHEN j'ouvre la page des écrans complémentaires
THEN je trouve connexion, accueil administrateur, imports (dépôt et suivi), correspondances, menu utilisateur ouvert, Mon compte, et la fiche projet avec marge masquée
```

### CA-2 (alternatif) : Deux thèmes
```gherkin
GIVEN chaque nouvel écran
WHEN je l'affiche
THEN il existe en thème clair et en thème sombre, avec les seuls tokens de design/theme.css
```

### CA-3 (alternatif) : Copie versionnée
```gherkin
GIVEN les maquettes validées
WHEN je regarde design/maquettes/
THEN chaque nouvel écran y a sa copie HTML, clair et sombre
```

### CA-4 (erreur) : Validation du PO
```gherkin
GIVEN des maquettes non validées
WHEN un worker démarre US-036 ou US-037
THEN il s'arrête : la validation du PO est un prérequis
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Maquettes (canvas Design) | Artboards `project/*.dc.html` + `canvas.json`, composants et tokens des maquettes existantes |
| Dépôt | Copies HTML dans `design/maquettes/`, mêmes noms que les écrans |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Lire `SKILL.md` du canvas avant toute écriture. Mon compte : identité, rôle, mode de connexion (profil simulé, lecture seule), thème, déconnexion. Marge masquée : valeur « Masquée », motif en texte, icône cadenas, aucun euro.
