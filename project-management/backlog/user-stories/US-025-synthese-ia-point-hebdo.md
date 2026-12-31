# US-025: Proposition de synthèse IA du point hebdomadaire

## Métadonnées
- **ID**: US-025
- **EPIC**: EPIC-006
- **Sprint**: sprint-6-bu_et_p1
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Should
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-030
- **Dépend de**: US-011
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 7.5 ; architecture/security.md § 6

## User Story

**En tant que** chef de projet (P-001),
**je veux** une proposition de synthèse de mon point,
**afin** de gagner du temps.

## Conversation

- Quel fournisseur pour la démonstration tant que D8 n'est pas tranché ?
- Le CP peut-il éditer la proposition avant validation ?

## Critères d'Acceptation

### CA-1 (nominal) : Proposition
```gherkin
GIVEN un point rempli et la fonction activée
WHEN je demande la synthèse
THEN une proposition s'affiche, marquée « proposition, à valider »
```

### CA-2 (alternatif) : Validation
```gherkin
GIVEN une proposition
WHEN je la valide
THEN elle est enregistrée comme synthèse du point avec mon nom
```

### CA-3 (alternatif) : Pseudonymisation
```gherkin
GIVEN un point citant une personne
WHEN la synthèse est demandée
THEN le texte envoyé contient son code, jamais son nom, et aucun chiffre
```

### CA-4 (erreur) : Fonction coupée
```gherkin
GIVEN IA_ACTIVE=0
WHEN j'ouvre le point ou j'appelle POST /api/v1/points-hebdo/{id}/synthese
THEN le bouton est absent et l'API répond 503
```

### CA-5 (erreur) : Plafond atteint
```gherkin
GIVEN 20 synthèses déjà demandées aujourd'hui
WHEN j'en demande une autre
THEN la réponse est 429 et l'appel n'est pas envoyé
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | PointHebdo > bouton Synthèse et bloc Proposition ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | POST /api/v1/points-hebdo/{id}/synthese ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | appel_ia (sans contenu) ; migration versionnée et réversible |

## Notes techniques

Port AssistantRedaction, adaptateur simulé en test et en démonstration sans fournisseur.

## Décisions du PO (planification du 30/12)

- API Anthropic, modèle `claude-opus-5-6` (`IA_MODELE`) ; appel réel seulement si `IA_ACTIVE=1` et `ANTHROPIC_API_KEY` présente, adaptateur simulé sinon (dev, test, demo ; jamais d'appel réel dans les tests).
- Route retenue : `POST /api/v1/projets/{projetId}/points-hebdo/synthese` (le point n'existe pas avant sa publication, le chemin `/points-hebdo/{id}/synthese` de la fiche ne convient donc pas). Corps : le point en cours (`statutGlobal`, `cotations`, `justification`, `notes`). Réponse 200 : `etat` = `proposition_a_valider`, `libelle`, `texte`.
- Données minimisées : niveaux et tendances, texte pseudonymisé ; ni projet, ni client, ni coût.
- Le chef de projet relit et modifie la proposition avant publication ; l'auteur est enregistré à la publication du point (CA-2), pas à la proposition.
- Plafond de 20 par jour compté en heure de Paris, y compris les appels en échec.

## Écarts admis avec la maquette

- **Numérotation** : la maquette numérote « 4. Synthèse » après trois sections ; l'écran réel a quatre sections, le bloc remplace donc « 4. Note pour le directeur de projet » (même champ `synthese`, même `id`). Le texte libre de la note devient « Synthèse de la semaine ».
- **Brouillon** : « Garder en brouillon » et « brouillon enregistré à 09:12 » de la maquette n'existent pas dans l'écran livré (hors périmètre US-025).
- **Colonne « Importé cette semaine »** : inchangée par rapport à l'écran livré (la maquette l'abrège).
- **Chargement** : bouton désactivé et libellé « Rédaction en cours… », lignes grisées fixes (sans animation), annoncé par `role="status"` ; géré par `data-loading` de Live Components.
- **Compteur** : « n propositions demandées aujourd’hui sur 20 » est affiché avant la demande ; il est remplacé par le bandeau de plafond ou d'indisponibilité, comme dans les états de la maquette.
- **Comparaison** (TASK-306) : faite au navigateur (Chromium, 1 470 et 375 px, clair et sombre) contre `point-hebdomadaire-synthese*` : étiquette, zone de texte, trois boutons, notes et focus sont conformes ; seuls les écarts ci-dessus subsistent. Le texte d'information est plus long que celui de la maquette car il décrit ce que fait vraiment le pseudonymiseur (noms de personnes connues remplacés par un code, chiffres masqués, nom inconnu non détecté ; ni projet, ni client, ni coût envoyés).
- **Retours de l'audit UX** : région `aria-live="polite"` toujours présente (le texte seul apparaît pendant le chargement ; `aria-busy` retiré faute de moyen de le piloter par `data-loading`), focus placé sur la proposition (contrôleur Stimulus `focus-auto`), champs justification, synthèse et proposition bornés à `maxlength="2000"`.
- **Preuves** : `features/projet/synthese-ia.feature` (7 scénarios : CA-1 à CA-5, texte envoyé capturé et vérifié), `tests/Integration/Parite/SynthesePariteTest.php`. Non fait : axe-core automatisé (outil à Chrome distant) ; essai avec une vraie clé : à faire par le PO.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| TASK-297 | DOC | ADR-011 : section « Synthèse IA » | fait |
| TASK-298 | UX | Maquette du bloc Synthèse | fait (validée par le PO) |
| TASK-299 | DB | Journal `appel_ia` (migration `Version20261231040000`) | fait |
| TASK-300 | BE | Pseudonymiseur et consigne | fait |
| TASK-301 | BE | Port, adaptateurs simulé et Anthropic | fait |
| TASK-302 | BE | `ProposerSyntheseHandler` | fait |
| TASK-303 | BE | API de proposition | fait |
| TASK-304 | FE-WEB | Bouton et bloc Proposition | fait |
| TASK-305 | TEST | Behat et parité écran/API (Behat attend TASK-304) | partiel : intégration API et écran faites, Behat et axe-core non faits |
| TASK-306 | REV | Revue DoD et fidélité | à faire |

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
