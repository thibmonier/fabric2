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

- Maquettes `design/maquettes/preparation-point*.html` (claires et sombres, états, mobile), validées par le PO : l'écran les suit, les écarts sont listés ci-dessous.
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
WHEN il appelle `POST /api/v1/projets/{id}/preparation-point` sur un projet hors de son périmètre
THEN la réponse est 404 ; sur son propre projet, ou pour l'administrateur, elle est 403 (projet visible sans droit de préparer, règle de US-065) ; seul le directeur prépare le point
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
- Droit `PROJET_PREPARER_POINT` : le directeur seul (décision du PO du 02/01/2027, US-065 : l'administrateur lit les projets sans déclencher d'appel IA facturé, il reçoit 403) ; le chef de projet responsable, qui voit le projet, reçoit 403, et 404 hors de son périmètre (CA-6, règle de US-065, correction du 02/01/2027).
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

## Écran livré (sprint 9, lane K : TASK-552, 553, 554)

- Route `GET /projets/{id}/preparation-point` (`projet_preparation_point`) et Live Component `PreparationPoint` ; droit `PROJET_PREPARER_POINT` (403 pour le chef de projet responsable et l'administrateur, qui voient le projet ; 404 hors périmètre). Même handler que l'API.
- Les notes portent l'ancre `#note-{id}` (fil des notes) et les risques `#risque-{id}` (fiche) : c'est la cible des liens de source.
- Lien d'accès : bouton « Préparer le point CP / DP » sur la fiche, pour le directeur seulement.
- Décisions : tout élément est retenu par défaut ; « Valider la sélection » affiche la sélection (texte corrigé possible, 300 caractères) sans l'enregistrer (`shortcut` dans le code : à persister quand le PO dit où elle atterrit) ; le texte signale les codes COL1, PROJET, CLIENT ; le libellé de la source est relu dans le projet.

## Pré-clôture du sprint 9 (décisions du PO du 02/01/2027)

- Les codes de la réponse de l'IA (COL1, PROJET, CLIENT) sont remplacés par les vrais noms (`Pseudonymiseur::restituer`) en un seul point, avant l'écran, l'API et la note publiée ; rien de plus n'est envoyé au fournisseur. La synthèse du point hebdomadaire (US-025) avait le même défaut : corrigée de la même façon.
- Chaque source de la consigne est délimitée (`<source ref="N1">…</source>`) et déclarée comme donnée, jamais comme instruction ; les e-mails, liens et téléphones sont masqués avant l'envoi (ADR-011).
- Zone cliquable de chaque élément : 44 px au moins (le libellé porte la case).

## Décision du PO du 02/01/2027 : la sélection validée est enregistrée

- « Valider la sélection » publie une note dans le fil de notes du projet (type `note`, aucun nouveau modèle) par `AjouterNoteHandler`, auteur = le directeur connecté. Texte : « Ordre du jour du point CP / DP », puis une ligne `- Type : texte (source : note du 10/12)` ou `(source : risque « libellé »)` par élément retenu, texte tel que corrigé. Les éléments écartés ne sont jamais écrits (CA-2). Une note publiée n'est plus modifiable (règle du fil).
- Après validation, l'écran confirme « Ordre du jour enregistré dans le fil de notes » avec un lien `…/notes#note-{id}`.
- Pas de doublon : avant d'écrire, le fil est relu ; une note du même auteur au texte identique est réutilisée (couvre le double clic et une seconde validation).
- Sélection vide : message existant, rien n'est écrit.
- Droits : seul le directeur prépare (`PROJET_PREPARER_POINT`) ; l'écriture exige en plus `PROJET_NOTER` (`DroitProjets::exigerNoter`), que le directeur détient.
- Limite d'une note (2 000 caractères) : **refus avec message clair, pas de troncature ni de découpage** (le fil n'a pas de note liée ; dix éléments de 300 caractères peuvent la dépasser). Le directeur retient moins d'éléments ou raccourcit ; rien n'est écrit.
- API : `POST /api/v1/projets/{id}/preparation-point` n'enregistre rien et n'est pas modifiée ; la parité passe par l'API des notes existante (`POST` d'une note).
- Point d'attention : les textes proposés contiennent les codes `COL1`, `PROJET`, `CLIENT` (jamais re-substitués) ; ils sont donc publiés tels quels dans la note, que le directeur peut corriger avant validation.

## Comparaison à la maquette

| Élément de la maquette | Livré | Écart admis et raison |
|------------------------|-------|-----------------------|
| Section « Point hebdomadaire · semaine N » et bouton « Préparer le point » | Livré, clair et sombre | Le sous-titre ne dit pas « Camille Roux a déclaré le projet Critique » : le statut déclaré n'est pas lu par l'écran (hors périmètre) |
| Éléments proposés, chacun avec case, type, texte et « Source : … » | Livré | Le type affiché est celui de l'élément (décision, action, risque, arbitrage, point), pas celui de la source ; le lien vise la note dans le fil des notes ou le risque dans la fiche |
| Mentions « Proposition de l'IA, non validée » et « Simulation », bandeau « Mode simulation » | Livré | Apostrophe droite, celle de `PreparationPoint::LIBELLE` |
| « Valider la sélection (n) », « Tout écarter », phrase « Rien n'est ajouté… » | Livré | Ajout : « Corriger le texte » par élément, la validation affiche la sélection sans l'enregistrer |
| État « Fonction coupée » | Livré | Aucun |
| État « Plafond atteint » | Livré | Aucun |
| État « Éléments écartés » : bandeau avec le nombre | Livré | Le tableau « Voir les éléments écartés » n'est pas livré : le texte des éléments écartés n'est jamais conservé (CA-2, aucun contenu journalisé) |
| « Valider la sélection (n) » et bandeau « Ordre du jour enregistré dans le fil de notes » | Livré (décision du PO du 02/01/2027), mêmes classes du Bandeau que les autres écrans | Bandeau de succès et lien « Voir la note dans le fil » : ajouts sans maquette, dans la charte ; la phrase « Rien n'est ajouté… » devient « Rien n'est enregistré avant votre validation » |
| Barre d'onglets, « Point hebdomadaire » actif | Barre inchangée | Pour le directeur l'onglet reste masqué (règle de US-064) : aucun onglet actif ; le fil d'Ariane nomme l'écran |
| Titre « Portail adhérents » | Livré autrement | Le gabarit commun des sous-écrans donne « Préparer le point CP / DP · projet » |
| Maquette 375 px | Livré par la mise en page fluide | Mesurée à 375 px par `Tools/verifier-mobile.sh` : 0 défaut à l'état « Fonction coupée » ; la zone cliquable de chaque élément (libellé qui porte la case de 22 px) fait au moins 44 px (pré-clôture du sprint 9) |
| États « aucune matière » et « erreur du fournisseur » | Livrés | Sans maquette : bandeau et message dans la charte |
| Éléments proposés à l'ouverture | Livré après clic | La maquette montre le résultat ; l'écran s'ouvre sans appel, le bouton déclenche la préparation (plafond) |
