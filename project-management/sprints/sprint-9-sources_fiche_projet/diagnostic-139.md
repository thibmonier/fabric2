# Diagnostic des plantages FrankenPHP (code 139) — TASK-482

Action 3 de la rétro du sprint 8. **Statut : cause non trouvée, aucun arrêt relevé à ce jour (0 sur 3 nécessaires).** Aucune conclusion n'est tirée sans preuve.

## Outillage livré

- `Tools/releve-arret-web.sh [--projet <nom>]` : écoute `docker events` (évènement `die` du service `web`) et ajoute à `var/arrets-web.log`, pour chaque arrêt, l'évènement brut, `ExitCode`, `OOMKilled`, `FinishedAt`, `Error` (`docker inspect`) et la valeur de `ZEND_DONT_UNLOAD_MODULES` dans le conteneur. Un code 139 est marqué `(SIGSEGV)`. Test : `Tools/tests/releve-arret-web.test.sh`.
- `compose.diagnostic-139.yaml` : ajoute `ZEND_DONT_UNLOAD_MODULES=1` au service `web` pour l'essai.

## Protocole

1. Lancer le relevé en arrière-plan avant `docker compose up` : `Tools/releve-arret-web.sh --projet <nom-compose> &` (le script tourne sur l'hôte, à côté de Docker).
2. Au premier arrêt 139 relevé : noter la ligne du journal (ExitCode 139, OOMKilled false → ni OOM ni arrêt demandé), puis relancer avec `docker compose -f compose.yaml -f compose.diagnostic-139.yaml up -d web`.
3. Comparer la fréquence des arrêts avec et sans la variable sur une durée comparable. Conclure « cause trouvée » seulement si les arrêts cessent avec la variable ; sinon, après trois arrêts relevés sans cause, consigner les trois lignes ici et ouvrir une investigation (core dump, `gdb`).

## Piste publique : php/frankenphp#2986 (non démontrée)

Le ticket décrit un SIGSEGV (139) après le redémarrage des workers (`watch` ou `POST /frankenphp/workers/restart`) quand `intl` a été utilisé avant (`Collator`) : l'extension est déchargée avec `libicui18n`, le cache ICU (`libicuuc`) garde des objets pointant vers du code démappé ; avec `ZEND_DONT_UNLOAD_MODULES=1` le ticket ne reproduit plus le plantage (0 sur 12 contre 10 sur 12). Le ticket était ouvert à la date de ce diagnostic.

Éléments qui ne collent pas, ou pas encore, avec notre cas : notre image installe bien `intl` (Dockerfile), mais le Caddyfile de dev par défaut n'a ni directive `worker` ni `watch`, donc rien n'indique le redémarrage de workers du scénario. **Piste non démontrée tant qu'un arrêt relevé ne la confirme** ; elle reste l'hypothèse à tester en premier car l'essai est gratuit.

## Relevés

| Date | ExitCode | OOMKilled | Variable `ZEND_DONT_UNLOAD_MODULES` | Remarque |
|---|---|---|---|---|
| — | — | — | — | aucun arrêt relevé (script livré le 2027-01-02) |

## Limite

Le lancement n'est pas déclenché par `docker compose up` : Compose ne lance pas de processus sur l'hôte, et un service compose exigerait de monter `/var/run/docker.sock` dans un conteneur (accès root équivalent à l'hôte) et d'ajouter une image. Décision laissée au PO.
