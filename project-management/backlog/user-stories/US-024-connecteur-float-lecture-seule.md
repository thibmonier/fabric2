# US-024: Connecteur Float en lecture seule

## Métadonnées
- **ID**: US-024
- **EPIC**: EPIC-006
- **Sprint**: sprint-6-bu_et_p1
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Should
- **Persona**: P-004
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-032
- **Dépend de**: US-002, US-004
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 6.1 ; ADR-004 ; architecture/security.md § 1 (élévation)

## User Story

**En tant que** administrateur (P-004),
**je veux** un connecteur Float qui ne peut pas écrire,
**afin** de protéger Float.

## Conversation

- Le test sur un échantillon réel autorisé se fait-il hors dépôt (PT-03) ?
- Fréquence d'import planifiée ?

## Critères d'Acceptation

### CA-1 (nominal) : Import planifié
```gherkin
GIVEN un jeton Float de test
WHEN le Scheduler lance l'import
THEN les affectations passent par le format commun et sont appliquées
```

### CA-2 (alternatif) : Correspondance
```gherkin
GIVEN une personne Float inconnue
WHEN l'import s'exécute
THEN elle devient une anomalie « identifiant_inconnu »
```

### CA-3 (alternatif) : Pagination
```gherkin
GIVEN plus de 200 affectations
WHEN l'import s'exécute
THEN toutes les pages sont lues
```

### CA-4 (erreur) : Verbe interdit
```gherkin
GIVEN le connecteur
WHEN une méthode autre que GET est tentée
THEN elle est bloquée avant l'envoi et un test automatisé le prouve
```

### CA-5 (erreur) : Jeton invalide
```gherkin
GIVEN un jeton refusé par Float (401)
WHEN l'import s'exécute
THEN il échoue proprement, sans journaliser le jeton, et l'échec est visible sur l'écran Imports
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Source « Float » sur l'écran Imports ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/imports/{id} (source float_api) ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | source float_api, import, affectation ; migration versionnée et réversible |

## Notes techniques

Jeton en variable d'environnement uniquement. Client HTTP simulé en test.

## Décisions du PO (sprint 6)

- Import quotidien à 06:00 (Europe/Paris) par `symfony/scheduler`, lancement manuel par la commande `app:importer-float`, `POST /api/v1/imports/float` et le bouton de l'écran Imports.
- Adaptateur simulé en dev, test et demo ; réel seulement si `FLOAT_API_TOKEN` existe (posé par le PO). Essai sur échantillon réel hors dépôt (PT-03) : à faire par le PO, contrat Float à confirmer (ADR-010).

## Écarts admis avec la maquette (imports-float*, clair et sombre)

- Le message d'échec ne dit pas « erreur 401 » en dur : l'import rejeté ne conserve pas sa cause (pas de colonne dédiée) ; il dit « jeton refusé (401) ou Float n'a pas répondu » et renvoie au journal.
- La colonne « Anomalies » du tableau garde le nombre et le lien « Suivre » existants (pas le lien « à rattacher »).
- La carte « Fichiers CSV » de la maquette est le formulaire de dépôt existant (la source Float n'y est pas proposée : elle n'a pas de fichier).
- **Revue de fidélité (TASK-295 et suivantes)** : comparaison au navigateur (Chromium, 1 470 et 375 px, clair et sombre) de l'écran Imports contre `imports-float*`. Défaut corrigé : la puce « Lecture seule » et le statut « Reçu » s'étiraient sur toute la largeur de la carte, la classe `.puce` désignant aussi la pastille de choix du fil de notes (renommée `puce-neutre`). Écarts restants, admis : l'en-tête de la coque affiche « Données fictives · import du … » et non « Everwin : … · Float : … » (fraîcheur par source, US-023) ; le tableau de suivi garde son lien « Suivre » ; l'état « Reçu » du premier import n'a pas de maquette.
- **Retours de l'audit UX** : message `role="status"` « Import Float lancé » avec lien vers le suivi, bouton « Import en cours… » (`aria-disabled`) tant qu'un import Float est reçu ou validé, texte « le suivi se met à jour » retiré (rechargement manuel). Le bandeau d'échec reste unique pour jeton refusé et Float injoignable : l'import rejeté ne conserve pas sa cause (pas de colonne), un message par cause demande de la stocker (à planifier).
- **Preuves** : `features/integration/float.feature` (11 scénarios, Float simulé par `MockHttpClient` qui garde chaque requête : pages 1 et 2, uniquement des GET, verbes interdits bloqués avant l'envoi, jeton absent du journal, de l'écran et de l'API), `tests/Integration/Parite/ImportFloatPariteTest.php`. Non fait : axe-core automatisé sur l'écran Imports (l'outil `Tools/axe-audit.mjs` exige un Chrome distant) ; contrastes issus des jetons de `theme.css`.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 5` | - |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

0/0 tasks complétées (0%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [ ] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [ ] Tests unitaires passent
- [ ] Tests d'intégration passent (dont droits écran et API)
- [ ] Documentation mise à jour (OpenAPI exporté)
