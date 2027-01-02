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

## Clôture côté Float (02/01/2027)

**Close côté Float : remplacée par l'import CSV (US-067, ADR-015).** Le PO ne peut pas obtenir de jeton : l'essai réel par l'API (TASK-344) est annulé (non supprimé) avec la mention « remplacée par l'import CSV (US-067) ». L'API Float reste disponible derrière `FLOAT_ACTIF`, désactivée ; le commutateur, la sonde et l'adaptateur simulé sont conservés. L'essai réel Anthropic reste consigné (fait le 01/01/2027, ADR-011).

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

## Décisions du PO (sprint-goal, 31/12/2026)

- Le jeton Float posé sur demo n'est pas encore le bon : la simulation reste active tant que `FLOAT_ACTIF=1` n'est pas posé **en plus** du jeton (TASK-341, livrée). L'écran Imports affiche « Float simulé » ou « Float réel ».
- Ne pas activer l'import réel sans décision du PO.

## Documentation Float (TASK-339)

Relue le 31/12 sans navigateur : jeton `Bearer` et `User-Agent` avec contact confirmés, ressource « Allocations » confirmée par le menu de la référence ; URL de base, champs, `status` et pagination restent illisibles. Le mappage de l'ADR-010 demeure une hypothèse, aucun champ inventé ; la sonde tranchera.

## Essai réel sur demo (TASK-344, à faire après déploiement par l'orchestrateur)

1. Sonde : `railway run php bin/console app:verifier-connecteurs` (un GET Float, un appel Anthropic de 8 jetons ; aucun secret en sortie).
2. Recharger le jeu fictif : `railway run php bin/console doctrine:fixtures:load --group=jeu-fictif --append --no-interaction`, puis relancer l'import Float par le bouton (simulé tant que `FLOAT_ACTIF` n'est pas posé) : une seule anomalie attendue, `identifiant_inconnu` (clé `99999`).
3. Consigner ici et dans l'ADR-010 : résultat de la sonde (« joignable », « refusé (401) », « injoignable (code) »), sans secret.

Résultat de la sonde : _à renseigner pour Float_.

- **Anthropic (TASK-387)** : Essai réel Anthropic sur demo, le 01/01/2027 après l'ajout de crédit par le PO : `app:verifier-connecteurs` répond « joignable » (1 356 ms), sans secret en sortie. Float reste « non configuré » (jeton invalide, `FLOAT_ACTIF` non posé) : TASK-344 reste ouverte, bloquée tant que le PO n'a pas de jeton Float valide.
