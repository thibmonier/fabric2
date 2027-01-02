# ADR-010 — Connecteur Float en lecture seule

> **Amendé le 02/01/2027 par l'[ADR-015](ADR-015-import-csv-float-people.md)** : faute de jeton, l'import réel passe par l'export CSV « people » (source `float-people`). L'API reste disponible derrière `FLOAT_ACTIF`, désactivée ; l'essai réel (US-043, TASK-344) est remplacé. Le contrat ci-dessous reste une hypothèse non vérifiée.

- **Statut** : Accepté (le mappage champ à champ reste à valider par le PO sur un échantillon réel, hors dépôt : PT-03)
- **Date** : 2026-12-31
- **Références** : US-024, TASK-288 à TASK-296, ADR-004, ADR-011

## Contexte

Float planifie les allocations des personnes sur les projets. US-024 les importe chaque jour dans le format commun
(ADR-004) sans jamais écrire dans Float.

## Vérification de la documentation Float (TASK-288)

La documentation officielle publique (`developer.float.com`, API 3.0) a pu être lue **en partie** : authentification par
jeton `Authorization: Bearer <jeton>`, en-tête `User-Agent` obligatoire (nom de l'application et contact), limites de
200 requêtes GET par minute, réponses 401/422 et JSON par défaut. La page de référence des ressources (champs des personnes,
projets et allocations) et la pagination se chargent côté navigateur et **n'ont pas pu être lues**. Le contrat ci-dessous
est donc une **hypothèse minimale**, isolée dans `AllocationsFloatJson` et `FloatHttpAffectations` : à confirmer avant le
premier appel réel.

| Point | Hypothèse |
|-------|-----------|
| URL de base | `https://api.float.com/v3/` (fixée dans `config/packages/framework.yaml`, jamais fournie par l'utilisateur) |
| Ressource | `GET allocations?page=N&per-page=200` |
| Pagination | en-tête `X-Pagination-Page-Count` ; sans lui, la lecture s'arrête à la première page de moins de 200 lignes |
| Allocation | `allocation_id`, `people_id`, `project_id`, `start_date`, `end_date` (AAAA-MM-JJ), `hours` (heures par jour ouvré), `status` (1 = provisoire, sinon ferme) |

### Relecture du 31/12 (TASK-339)

Nouvelle lecture de `developer.float.com` par outil de lecture web (sans navigateur) : **confirmé** : jeton `Authorization: Bearer`, en-tête
`User-Agent` obligatoire « avec le nom de l'application et un e-mail de contact » ; le menu de la référence nomme la ressource
**« Allocations »** (distincte de « Project Tasks »), ce qui conforte `GET allocations`. **Toujours non lisible** (contenu chargé côté
navigateur, page de pagination en 404) : URL de base, champs d'une allocation, valeurs de `status`, pagination. Le mappage ci-dessus reste donc une
hypothèse, sans champ inventé ; `AllocationsFloatJson` et `FloatHttpAffectations` sont inchangés. C'est la sonde `app:verifier-connecteurs` (US-043)
qui tranchera au premier appel autorisé, avec un jeton valide ; un écart ouvrira une story.

## Décision

- Port `AffectationsFloat` (Domain) : une seule méthode de lecture. Adaptateur réel `FloatHttpAffectations`, derrière le
  décorateur `ClientGetSeulement` qui lève `VerbeInterdit` pour tout verbe autre que GET **avant** l'envoi (CA-4).
- Adaptateur réel actif seulement si `FLOAT_API_TOKEN` n'est pas vide **et** `FLOAT_ACTIF=1` (US-043, décision du PO du 31/12 : le jeton
  posé sur demo n'est pas encore valide) ; sinon `AffectationsFloatSimulees` (jeu `fixtures/float/affectations.json`, dates relatives à la
  semaine courante) en dev, test et demo seulement (ailleurs : `JetonFloatRefuse`, import rejeté). Aucun appel réel en test. Le port
  `ModeConnecteurFloat` (Domain) dit lequel est actif ; l'écran Imports affiche « Float simulé » ou « Float réel ».
- Le jeton ne figure ni dans un message d'exception, ni dans le journal, ni dans le dépôt (CA-5).
- `FloatSourceAdapter` implémente `SourceAdapter` : allocations → lignes `affectations` du format commun, une par semaine (lundi),
  `cle_source` = `<allocation_id>-<lundi>`, `collaborateur` = `people_id`, `projet` = `project_id`, `jours` = jours ouvrés × heures / 8,
  `nature` = `provisoire` si `status` = 1. `AdaptateurParSource` choisit CSV ou Float par le code de source ; `ImporterLotHandler` est inchangé.
- Les `people_id` et `project_id` sont des clés de la source `float_api` : un identifiant inconnu devient l'anomalie
  `identifiant_inconnu`, relié par l'administrateur à l'écran Correspondances (CA-2), puis l'import est relancé.
- Un jeton refusé (401) ou Float indisponible rejette l'import (statut « Rejeté ») au lieu de le laisser en cours ; la cause est au journal.
- Fréquence : chaque jour à 06:00 (Europe/Paris) par `symfony/scheduler` (message `LancerImportFloat`, file `async`) ; lancement manuel :
  `php bin/console app:importer-float`, `POST /api/v1/imports/float` (administrateur) ou bouton de l'écran Imports.

## Variables d'environnement (noms seulement)

`FLOAT_API_TOKEN` (jeton Float, absent = simulé en dev, test et demo, refus ailleurs), `FLOAT_ACTIF` (`1` pour activer le client réel ; absent ou autre = simulé même avec un jeton, comme `IA_ACTIVE`), `FLOAT_API_CONTACT` (e-mail de contact placé dans le `User-Agent`).

## Alternatives

- Expression cron (`RecurringMessage::cron`) : exige `dragonmantank/cron-expression`, non installé ; `every('1 day')` ancré à 06:00 Paris donne le même horaire, heure d'été comprise (testé).
- Client Float officiel : aucun SDK PHP maintenu, `symfony/http-client` suffit.

## Conséquences

- Le Scheduler exige un worker `messenger:consume scheduler_default async` en exploitation (ADR-011).
- Un import Float n'a pas de fichier : « Rejouer » n'existe pas pour lui, on relance l'import.
- Conversion heures → jours sur une journée fixe de 8 h (`shortcut:` dans `FloatSourceAdapter`).
