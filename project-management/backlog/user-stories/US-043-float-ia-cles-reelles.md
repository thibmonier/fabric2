# US-043: Confronter Float et l'IA à la réalité de demo

## Métadonnées
- **ID**: US-043
- **EPIC**: EPIC-006
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-032, FR-030
- **Dépend de**: US-024, US-025
- **Bloque**: -
- **Maquette de référence**: `imports*.html`, `imports-float*.html`, `design/maquettes/`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** administrateur de la plateforme,
**je veux** que l'import Float simulé se rapproche des clés de demo et que les appels réels à Float et à Anthropic soient vérifiés,
**afin** de démontrer un import sans anomalie et savoir, preuve à l'appui, que les connecteurs réels fonctionnent avant de les activer.

## Écarts admis avec la maquette

- Aucune maquette à produire : l'écran Imports est inchangé.
- Le contrat de l'API Float reste celui de l'ADR-010 tant que la documentation publique n'a pas pu être lue (elle se charge côté navigateur) : l'écart est consigné, pas masqué.

## Critères d'Acceptation

### CA-1 (nominal) : Import Float simulé sans anomalie
```gherkin
GIVEN les données fictives de demo chargées et les correspondances Float posées
WHEN l'administrateur lance l'import Float simulé
THEN l'import est appliqué sans anomalie et les allocations sont visibles dans le staffing des projets
```

### CA-2 (alternatif) : Clé Float inconnue
```gherkin
GIVEN un lot Float contenant une personne sans correspondance
WHEN l'import s'exécute
THEN seule cette ligne part en anomalie `identifiant_inconnu`, les autres sont appliquées
```

### CA-3 (nominal) : Sonde des connecteurs réels
```gherkin
GIVEN `FLOAT_API_TOKEN`, `FLOAT_API_CONTACT` et `ANTHROPIC_API_KEY` posés
WHEN l'administrateur lance la commande de vérification des connecteurs
THEN elle indique pour chaque connecteur « joignable » ou la cause de l'échec, sans jamais afficher de jeton ni de clé
```

### CA-4 (erreur) : Connecteur non configuré
```gherkin
GIVEN aucune clé posée
WHEN la commande de vérification s'exécute
THEN elle indique « non configuré » et ne fait aucun appel réseau
```

### CA-5 (alternatif) : Jeton Float posé mais connecteur réel non activé
```gherkin
GIVEN `FLOAT_API_TOKEN` posé et `FLOAT_ACTIF` absent ou différent de `1`
WHEN l'import Float s'exécute (planifié à 06:00 ou par le bouton)
THEN l'adaptateur simulé répond, aucun appel n'est fait à Float, et l'écran Imports l'indique (« Float simulé »)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Intégration | Mappage Float confronté à la documentation ou écart consigné ; correspondances de demo alignées |
| CLI | Commande en lecture seule (GET Float, un appel Anthropic minimal sur texte fictif), sans secret en sortie |
| Configuration | Commutateur `FLOAT_ACTIF=1` (comme `IA_ACTIVE`) : sans lui, l'adaptateur Float simulé est utilisé même si le jeton est posé ; README et ADR-010 mis à jour |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Les trois variables sont posées sur demo depuis le 31/12. Aucune donnée réelle n'est envoyée : texte fictif seulement (ADR-011). Un appel Anthropic coûte quelques centimes. Décision du PO (31/12) : le jeton Float posé sur demo n'est pas encore valide ; on garde la simulation tant que le bon jeton n'est pas obtenu, d'où le commutateur `FLOAT_ACTIF`. La sonde peut tester le jeton sans activer l'import réel.
