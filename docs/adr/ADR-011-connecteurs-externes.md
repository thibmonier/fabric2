# ADR-011 — Connecteurs externes : Float (lecture seule) et synthèse IA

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
- Le Scheduler exige un worker `messenger:consume scheduler_default` en exploitation.
- Surface de chaîne d'approvisionnement accrue (SDK et ses dépendances) : `composer audit` fait partie de la CI.
