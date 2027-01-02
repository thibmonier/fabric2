# ADR-011 — Connecteurs externes : Float (lecture seule) et synthèse IA

> **Amendé le 02/01/2027 par l'[ADR-015](ADR-015-import-csv-float-people.md)** : l'import Float réel est un dépôt de fichier CSV par l'administrateur ; l'import quotidien de l'API n'est plus lancé hors dev, test et demo tant qu'aucun jeton n'est posé.

- **Statut** : Accepté
- **Date** : 2026-12-30
- **Références** : US-024, US-025, TASK-247, décisions du PO du sprint 6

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

## Essai réel Anthropic (TASK-387)

Le 01/01/2027 sur demo, après l'ajout de crédit, la sonde répond « joignable » (1 356 ms). Un compte sans crédit répondait « injoignable (400) » ; la sonde le distingue désormais par « refusé : facturation » (US-052, code de sortie 2), classé par le type d'erreur du SDK et jamais par le message.
