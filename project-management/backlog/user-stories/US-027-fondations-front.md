# US-027: Fondations du front : polices, CSS par composant, Turbo

## Métadonnées
- **ID**: US-027
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-023
- **Dépend de**: -
- **Bloque**: US-028, US-029, US-030
- **Maquette de référence**: toutes (police, tokens)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** utilisateur de l'application,
**je veux** une navigation fluide et la typographie de la charte sur toutes les pages,
**afin** de retrouver le rendu des maquettes sans rechargement complet.

## Écarts admis avec la maquette

- Google Fonts remplacé par un woff2 auto-hébergé (CSP `default-src 'self'`) : une seule police **variable** (sous-ensemble latin, graisses 400 à 700) au lieu de quatre fichiers, même rendu.
- Barre de progression de Turbo : sa balise `<style>` injectée est bloquée par la CSP ; `assets/app.js` empêche son insertion et `assets/styles/turbo.css` la remplace (couleur `--color-accent`, jeton du thème), sans nonce.
- Aucun `style=` : les styles inline des maquettes deviennent des classes (CSP `style-src 'self'`).

## Critères d'Acceptation

### CA-1 (nominal) : Police de la charte
```gherkin
GIVEN une page de l'application
WHEN elle se charge
THEN Plus Jakarta Sans est servie depuis l'application et appliquée
```

### CA-2 (nominal) : Navigation Turbo
```gherkin
GIVEN deux pages
WHEN je clique un lien du menu
THEN la page change sans rechargement complet et le thème reste appliqué
```

### CA-3 (alternatif) : Thème et session hors Turbo
```gherkin
GIVEN la bascule de thème ou la connexion
WHEN je l'utilise
THEN la page est rechargée entièrement (data-turbo=false)
```

### CA-4 (erreur) : CSP respectée
```gherkin
GIVEN la console du navigateur
WHEN je parcours les écrans
THEN aucune violation CSP n'apparaît, y compris pour la barre de progression Turbo
```

### CA-5 (erreur) : Garde CI
```gherkin
GIVEN un gabarit contenant style=
WHEN la CI s'exécute
THEN elle échoue
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Stimulus / Turbo) | `importmap()` avec nonce dans base.html.twig ; CSS découpé par composant ; barre Turbo stylée par notre CSS |
| CI | Étape `grep` qui refuse tout `style=` dans templates/ |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

ADR-007 « Front Symfony UX ». `symfony/ux-turbo`, `symfony/ux-twig-component` déclaré explicitement.
