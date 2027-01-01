# US-042: Corriger les écarts de la démonstration du sprint 6

## Métadonnées
- **ID**: US-042
- **EPIC**: EPIC-005
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-013, FR-007
- **Dépend de**: US-017, US-025, US-040
- **Bloque**: -
- **Maquette de référence**: `accueil-chef-de-projet*.html`, `alertes*.html`, `point-hebdomadaire*.html`, `design/maquettes/`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** que les alertes, le menu et le jeu fictif ne gênent plus la lecture de l'accueil ni la démonstration du point hebdomadaire,
**afin** de lire mes alertes avec des jours entiers, ouvrir mon point hebdomadaire depuis le menu et voir la synthèse IA à l'œuvre.

## Écarts admis avec la maquette

- Aucune maquette à produire : l'écart est entre l'application et des maquettes déjà validées.
- CA-4 : le formulaire n'a pas de point publié cette semaine, mais sa synthèse reste préremplie de celle de la semaine précédente (comportement de US-011, voulu) ; « vide » s'entend « aucun point de la semaine ».
- Le lien du menu n'a pas de maquette propre : la maquette `point-hebdomadaire.html` montre l'entrée « Point hebdomadaire » active, sans dire vers quel projet elle mène (réponse par défaut : le premier projet dont le point de la semaine est à faire).

## Critères d'Acceptation

### CA-1 (nominal) : Jours entiers dans les alertes
```gherkin
GIVEN une alerte de dépassement de budget de 99,99 jours
WHEN l'accueil du chef de projet s'affiche
THEN la valeur est lue « 100 j », comme sur la fiche projet, sans centième
```

### CA-2 (nominal) : Lien « Point hebdomadaire » du menu
```gherkin
GIVEN un chef de projet dont un projet n'a pas de point cette semaine
WHEN je clique sur « Point hebdomadaire » dans le menu latéral
THEN j'arrive sur le formulaire du point hebdomadaire de ce projet
```

### CA-3 (alternatif) : Tous les points sont faits
```gherkin
GIVEN un chef de projet dont tous les projets ont un point cette semaine
WHEN je clique sur « Point hebdomadaire » dans le menu latéral
THEN j'arrive sur la liste de ses points avec la semaine en cours en tête, jamais sur la liste des projets
```

### CA-4 (nominal) : Jeu fictif démontrable
```gherkin
GIVEN les données fictives rechargées
WHEN Camille ouvre le point hebdomadaire d'un de ses trois projets
THEN le formulaire est vide et le bouton « Proposer une synthèse » s'affiche
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Menu latéral, gabarits des alertes, aucun `style=` |
| API (API Platform) | Aucun changement de contrat : la valeur d'une alerte reste fournie avec ses centièmes dans l'API, seul l'affichage arrondit |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Écarts constatés sur demo (31/12/2026), consignés dans `sprint-6-bu_et_p1/sprint-review.md`. Aucun changement de schéma.

## Réalisation (sprint 7)

- Décision du PO (sprint-goal) : lien du menu = premier projet du chef de projet sans point cette semaine (ordre du nom), sinon le premier projet, dont l'écran montre l'historique avec la semaine en cours en tête ; sans projet, l'entrée disparaît (pas de lien mort). Sur l'écran d'un point, l'entrée garde le projet ouvert.
- Effet sur le jeu fictif : PRJ-003 (critique, analysé avec ses options) n'a plus de point cette semaine ; il reste critique, mais sans analyse du chef de projet pour la décision du directeur.
