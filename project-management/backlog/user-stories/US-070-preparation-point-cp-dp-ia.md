# US-070: Préparer le point CP / DP avec l'IA

## Métadonnées
- **ID**: US-070
- **EPIC**: EPIC-006
- **Sprint**: sprint-9-sources_fiche_projet
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Traçabilité
- **Implements**: FR-054, FR-030
- **Dépend de**: US-040, US-060
- **Bloque**: -
- **Maquette de référence**: `point-hebdomadaire-synthese*.html`, `accueil-directeur*.html` ; écran « Préparer le point CP / DP » à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** une préparation de mon point avec le chef de projet, où chaque élément renvoie à sa note,
**afin** de gagner du temps et ne rien inventer.

## Écarts admis avec la maquette

- Aucune maquette de la préparation : produite en TASK UX, à valider par le PO.
- Adaptateur simulé par défaut ; l'adaptateur réel (Anthropic) n'est utilisé que si la clé est présente ET que la fonction est activée ; aucun appel réel dans les tests (`MockHttpClient` et échec du test si un client réel est construit). Réutilise `AssistantRedaction`, `FabriqueAssistantRedaction`, `Pseudonymiseur`, `PlafondAppelsIa` et le journal d'appels existants.
- Réponse par défaut à faire valider : la préparation liste au plus dix éléments (décisions à prendre, actions échues, risques ouverts, arbitrages en attente) tirés des notes et risques du projet sur 4 semaines ; un élément sans note ni risque source est rejeté et ne s'affiche pas ; la proposition est distinguée d'une donnée établie et rien n'est publié sans validation du directeur (comme la synthèse du point).

## Critères d'Acceptation

### CA-1 (nominal) : Préparation avec sources
```gherkin
GIVEN un projet avec trois notes et deux risques sur 4 semaines
WHEN le directeur demande la préparation
THEN chaque élément affiche un lien vers sa note ou son risque, et la proposition est marquée « Proposition de l'IA, non validée »
```

### CA-2 (erreur) : Élément sans source rejeté
```gherkin
GIVEN une réponse de l'IA dont un élément ne cite aucune note ou risque existant
WHEN la préparation est construite
THEN cet élément n'apparaît pas, le rejet est journalisé sans contenu de note, et le nombre d'éléments écartés est indiqué
```

### CA-3 (nominal) : Adaptateur simulé par défaut
```gherkin
GIVEN aucune clé présente
WHEN le directeur demande la préparation
THEN l'adaptateur simulé répond de façon déterministe, la mention « Simulation » est visible et aucun appel réseau n'est émis
```

### CA-4 (nominal) : Adaptateur réel seulement si la clé existe
```gherkin
GIVEN une clé présente et la fonction activée
WHEN la préparation est demandée
THEN l'adaptateur réel est utilisé, les noms sont pseudonymisés dans la requête et le plafond d'appels est appliqué
```

### CA-5 (alternatif) : Fonction coupée ou plafond atteint
```gherkin
GIVEN la fonction désactivée ou le plafond d'appels atteint
WHEN le directeur ouvre l'écran
THEN le bouton est remplacé par l'explication, et le point hebdomadaire reste utilisable sans l'IA
```

### CA-6 (erreur) : Projet hors périmètre
```gherkin
GIVEN un chef de projet
WHEN il appelle `POST /api/v1/projets/{id}/preparation-point`
THEN la réponse est 404 ; le directeur et l'administrateur l'appellent sur les projets de leur périmètre
```

### CA-7 (erreur) : Aucun appel réel dans les tests
```gherkin
GIVEN la suite de tests
WHEN elle s'exécute sans clé
THEN aucun appel réel n'est émis et un test échoue si un client HTTP réel est construit
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Domaine | `PreparationPoint` et `ElementPreparation` (source obligatoire), règle pure de validation des sources |
| Application | `PreparerPointCpDpHandler` : collecte dans le périmètre, pseudonymise, appelle `AssistantRedaction`, valide, journalise |
| Infrastructure | Adaptateur simulé et adaptateur réel derrière `FabriqueAssistantRedaction` ; clé lue dans l'environnement, jamais journalisée |
| UI (Twig / Live Components) | Écran ou carte « Préparer le point CP / DP » : bouton, éléments sourcés, états désactivé et plafond, clair, sombre, 375 px |
| API (API Platform) | `POST /api/v1/projets/{id}/preparation-point`, mêmes handler et voter que l'écran, RFC 9457 |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Suite de la synthèse du point hebdomadaire (FR-030). Les notes sont des données personnelles : pseudonymisation avant envoi, aucun contenu dans les journaux. Exigence du PO : aucun appel réel dans les tests.

## Avancement du sprint 9 (vague back-end, sans l'écran)

Livré : TASK-547 (ADR-011 complété), 548 (domaine `PreparationPoint`, `ElementPreparation`, `ConsignePreparationPoint`, règle de validation des sources), 549 (`PreparerPointCpDpHandler`), 550 (port `AssistantPreparation`, adaptateurs simulé et réel, garde « aucun appel réel » en test), 551 (API `POST /api/v1/projets/{projetId}/preparation-point`, `docs/openapi.json`). CA-1 à CA-7 couverts côté domaine, application et API.

Décisions d'implémentation (réponses par défaut du PO, 02/01/2027) :
- Droit `PROJET_PREPARER_POINT` : le directeur seul (décision du PO du 02/01/2027, US-065 : l'administrateur lit les projets sans déclencher d'appel IA facturé, il reçoit 403) ; le chef de projet, même responsable, reçoit 404 (CA-6).
- Au plus 10 éléments, types `decision`, `action`, `risque`, `arbitrage`, `point` (ce dernier pour une simple note) ; un élément sans source valide est écarté et compté (`ecartes`).
- Le nom du projet et celui du client sont pseudonymisés (`PROJET`, `CLIENT`) en plus des collaborateurs ; ni auteur, ni responsable, ni date, ni coût ne partent.
- Sans note ni risque sur 4 semaines : réponse vide, aucun appel, aucun décompte du plafond.
- Le plafond (20 par jour et par profil) et le journal `appel_ia` sont partagés avec la synthèse du point hebdomadaire.

Reste pour l'écran (TASK-546, 552, 553, 554) :
- Maquette puis écran « Préparer le point CP / DP » : bouton visible si `DroitProjets::peutPreparerPoint($projet)`, appel du même `PreparerPointCpDpHandler` (pas de requête HTTP interne).
- Afficher `PreparationPoint::LIBELLE` (« Proposition de l'IA, non validée »), la mention « Simulation » si `simulation`, et le nombre d'éléments écartés (`ecartes`).
- Le lien de chaque élément vers sa source : `source.type` (`note` | `risque`) et `source.id` ; les notes et risques de l'onglet Synthèse doivent porter une ancre par identifiant (l'API ne fournit pas d'URL).
- États fonction coupée (`IaDesactivee`) et plafond atteint (`PlafondIaAtteint`) : remplacer le bouton par l'explication ; le point hebdomadaire reste utilisable sans l'IA.
- Texte des éléments : il contient des codes (`COL1`, `PROJET`, `CLIENT`) jamais re-substitués ; à signaler sur l'écran ou à traiter si le PO le demande.
