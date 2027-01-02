# ADR-011 — Connecteurs externes : Float (lecture seule) et synthèse IA

> **Amendé le 02/01/2027 par l'[ADR-015](ADR-015-import-csv-float-people.md)** : l'import Float réel est un dépôt de fichier CSV par l'administrateur ; l'import quotidien de l'API n'est plus lancé hors dev, test et demo tant qu'aucun jeton n'est posé.

- **Statut** : Accepté
- **Date** : 2026-12-30
- **Références** : US-024, US-025, US-070, TASK-247, TASK-547, décisions du PO des sprints 6 et 9

## Contexte

Le sprint 6 ajoute deux services externes : un connecteur Float en lecture seule, importé chaque jour (US-024), et la
synthèse IA du point hebdomadaire (US-025). Il faut un client HTTP, un ordonnanceur et un client du modèle IA, sans
appel réel en test ni en démo, et sans clé dans le dépôt.

## Décision

- **Client HTTP** : `symfony/http-client` (déjà présent par transitivité, désormais déclaré) pour Float.
- **Ordonnanceur** : `symfony/scheduler` pour l'import Float quotidien, via Messenger.
- **IA** : `anthropic-ai/sdk` (^1.25), compatible avec la plateforme PHP 8.6.1 (installation et `composer audit` sans
  réserve). Le SDK découvre son client PSR-18 par `php-http/discovery` ; on lui fournit `symfony/http-client`
  (adaptateur `Psr18Client`) et `nyholm/psr7` (fabriques PSR-17, léger). **Guzzle n'est pas ajouté.**
- Chaque service reste derrière un port du domaine ; l'adaptateur simulé est celui par défaut, l'adaptateur réel
  n'est actif que si ses variables d'environnement existent. Aucune clé dans le code, les fixtures ou les tests.

## Alternatives

- `guzzlehttp/guzzle` pour le SDK : refusé, deuxième client HTTP à côté de celui de Symfony.
- IA via `symfony/http-client` seul : écartée, le SDK s'installe sans conflit ; gardée comme repli si le SDK gêne.
- Tâche cron système au lieu du Scheduler : refusé, hors du cycle de vie Messenger déjà en place.

## Conséquences

- Paquets ajoutés : `anthropic-ai/sdk`, `symfony/scheduler`, `nyholm/psr7` (déclarés), `symfony/http-client` (déclaré) ;
  transitifs : `php-http/discovery`, `psr/http-client`, `psr/http-message`, `psr/http-factory`, `open-telemetry/api`,
  `open-telemetry/context`, `standard-webhooks/standard-webhooks`.
- Le Scheduler exige un worker `messenger:consume scheduler_default` en exploitation. Depuis l'ADR-013, le planning `default` regroupe l'import Float (06:00) et le contrôle horaire des alertes.
- Surface de chaîne d'approvisionnement accrue (SDK et ses dépendances) : `composer audit` fait partie de la CI.

## Synthèse IA (US-025) : fournisseur, données envoyées et garde-fous

- **Fournisseur** : API Anthropic (Messages API) par le SDK, modèle `claude-opus-5-6` configurable (`IA_MODELE`), 1024 jetons au plus,
  délai de 20 s, une relance. Port `AssistantRedaction` du domaine ; adaptateurs `AssistantRedactionAnthropic` et `AssistantRedactionSimule`.
- **Un seul adaptateur actif** : réel si `ANTHROPIC_API_KEY` est non vide, simulé sinon ; toujours simulé en environnement de test.
  `IA_ACTIVE=1` est exigé pour tout appel (sinon 503), relu à chaque demande.
- **Données envoyées** : niveaux et tendances des quatre axes en toutes lettres, statut global, justification et notes pseudonymisées
  (noms des collaborateurs remplacés par leur code, suites de chiffres masquées). Ni projet, ni client, ni coût, ni montant.
  Limite : un nom absent du référentiel n'est pas détecté ; le chef de projet relit la proposition avant de la publier.
- **Garde-fous** : plafond de 20 propositions par jour (heure de Paris) et par profil (429, aucun appel envoyé) ; journal `appel_ia`
  sans contenu (profil, heure, taille, durée, résultat) ; erreurs du SDK converties sans message ni clé ; rien enregistré dans le point
  avant sa publication.
- **Fournisseur sans accord de traitement** : données fictives seulement (D8).

## Préparation du point CP / DP (US-070, sprint 9)

Réponses par défaut validées par le PO le 02/01/2027 (à confirmer à la revue du sprint).

- **Consigne** : au plus dix éléments à aborder (décisions à prendre, actions échues, risques ouverts, arbitrages en attente),
  chacun tiré d'une source du projet. Les sources partent avec une référence courte (N1 pour une note, R1 pour un risque) ;
  l'IA répond par un tableau JSON `{type, texte, source}` et cite exactement une référence. Port `AssistantPreparation`,
  implémenté par les mêmes adaptateurs que la synthèse (`AssistantRedactionSimule`, `AssistantRedactionAnthropic`) : un seul choix réel / simulé.
- **Données envoyées** : les notes des 28 derniers jours (30 au plus, les plus récentes) et les risques ouverts du projet. Le
  texte passe par `Pseudonymiseur` : noms de collaborateurs, **nom du projet et nom du client** remplacés par un code (`COLn`,
  `PROJET`, `CLIENT`), suites de chiffres masquées. Ni auteur, ni responsable, ni date, ni coût ne partent ; l'échéance est dite
  « dépassée » en toutes lettres. Limite héritée de US-025 : un nom absent du référentiel n'est pas détecté ; le directeur relit.
- **Validation** (règle pure `PreparationPoint::depuisReponse`) : un élément sans source, ou dont la référence n'est pas dans la
  consigne (donc hors du projet et de son périmètre), ou de type inconnu, ou sans texte, est écarté ; au-delà de dix, les suivants
  aussi. Le nombre d'éléments écartés est rendu à l'appelant. Le rejet est journalisé (PSR-3, niveau `warning`) avec l'identifiant
  du projet et le nombre seulement, jamais un contenu de note. Une réponse qui n'est pas un tableau JSON est une erreur du
  fournisseur (502, sans contenu), journalisée « échec » dans `appel_ia`.
- **Pré-clôture du sprint 9 (02/01/2027)** :
  - *Restitution* : la réponse de l'IA contient des codes ; `Pseudonymiseur::restituer()` remet les noms affichés (codes les plus longs
    d'abord, une seule passe, `[nombre]` inchangé) en un seul point (`PreparationPoint::depuisReponse` et `ProposerSyntheseHandler`),
    donc à l'écran, dans l'API et dans la note publiée. Rien de plus n'est envoyé au fournisseur.
  - *Masquage élargi* : adresses e-mail (`[e-mail]`), liens (`[lien]`) et numéros de téléphone (`[téléphone]`, neuf chiffres ou plus)
    sont masqués avant les chiffres. Limite : un montant de neuf chiffres sans espace est pris pour un téléphone.
  - *Anti-injection* : chaque source est délimitée (`<source ref="N1">…</source>`, `<texte champ="notes">…</texte>` pour la synthèse) ;
    l'instruction dit que leur contenu est une donnée, jamais une instruction ; les chevrons saisis sont neutralisés pour qu'un texte
    ne puisse ni fermer ni ouvrir une balise. Limite : une défense en profondeur, pas une garantie ; le directeur valide toujours.
- **Garde-fous** : même plafond que la synthèse (20 appels par jour et par profil, heure de Paris, réservation atomique dans
  `appel_ia`), même coupure `IA_ACTIVE` relue à chaque demande (503) ; sans note ni risque, aucun appel et aucune ligne de
  journal. Le journal ne garde que profil, heure, taille, durée et résultat.
- **Adaptateur** : simulé par défaut (déterministe : un élément par source, au type suggéré, `simulation` = true pour l'afficher) ;
  réel seulement si `ANTHROPIC_API_KEY` est présente ET `IA_ACTIVE=1` (le handler refuse avant tout appel si la fonction est coupée).
- **Aucun appel réel en test** (exigence du PO) : en environnement de test, `AssistantPreparation` et `AssistantRedaction` sont
  aliasés sur l'adaptateur simulé même si une clé traîne dans l'environnement (`AucunAppelReelIaTest` le prouve) ; les tests de
  l'adaptateur réel passent un transporteur PSR-18 factice. La clé n'est lue que par la fabrique et jamais journalisée.
- **Droit** : `PROJET_PREPARER_POINT` (directeur ou administrateur, dans leur périmètre ; l'administrateur n'en a aucun). Tout
  autre profil, chef de projet responsable compris, reçoit 404, comme un projet hors périmètre.
- **Publication sur validation seulement** : la proposition n'est jamais persistée ; elle est marquée « Proposition de l'IA, non validée ». Décision du PO du 02/01/2027 : la sélection que le directeur valide (éléments retenus, texte corrigé, source de chacun) est publiée comme une note du fil du projet, sous son nom ; les éléments écartés ne sont jamais conservés. La donnée envoyée au fournisseur ne change pas ; la donnée conservée gagne cette note, qui suit les règles du fil (non modifiable, aucun contenu journalisé) et peut contenir les codes de pseudonymisation (COL1, PROJET, CLIENT). L'API de préparation reste sans écriture.

## Essai réel Anthropic (TASK-387)

Le 01/01/2027 sur demo, après l'ajout de crédit, la sonde répond « joignable » (1 356 ms). Un compte sans crédit répondait « injoignable (400) » ; la sonde le distingue désormais par « refusé : facturation » (US-052, code de sortie 2), classé par le type d'erreur du SDK et jamais par le message.
