# Pilotage de La Fabrique

Prototype (lot 0) de pilotage des projets de La Fabrique : Symfony 8.2, PHP 8.6, FrankenPHP, API Platform 5,
PostgreSQL 17. Interface Twig et API REST `/api/v1` partagent les mêmes règles ([ADR-002](docs/adr/ADR-002-interface-twig-live-components.md)).
Données fictives uniquement.

## Prérequis

- Docker et Docker Compose v2. **Rien d'autre** : PHP, Composer et les outils tournent dans les conteneurs.

## Démarrage

```bash
docker compose build web
docker compose run --rm --no-deps web composer install
docker compose run --rm --no-deps web php bin/console importmap:install
docker compose up -d db
docker compose run --rm web php bin/console doctrine:migrations:migrate --no-interaction
docker compose run --rm web php bin/console doctrine:fixtures:load --no-interaction --purge-with-truncate
docker compose up -d web worker
```

L'application répond sur <https://localhost:8443> (certificat local de Caddy : acceptez l'avertissement du navigateur ;
le cookie de session est `Secure`, donc HTTPS est nécessaire). La sonde est `https://localhost:8443/sante`.
Choisissez un profil de démonstration sur `/connexion` (Camille, chef de projet ; Dominique, directeur ; un administrateur).

### Migrations automatiques en local

Au démarrage du service `web` de développement (`docker compose up`), `docker/entrypoint-dev.sh` applique les migrations en retard
(`doctrine:migrations:migrate --no-interaction --allow-no-migration`) avant de lancer le serveur : un merge ne laisse plus la base locale
en retard (erreur SQL « colonne absente »). Un échec de migration arrête le conteneur avec un message clair. Les commandes
`docker compose run --rm web <commande>` ne migrent pas. `MIGRATIONS_AUTO=0` désactive le comportement ; il n'agit jamais en `demo` ni en
production (demo migre avant chaque déploiement, `.railway/railway.ts`). La base de test se prépare avec `Tools/preparer-bases-test.sh`.
Test : `Tools/tests/entrypoint-dev.test.sh`.

La migration n'a lieu qu'au démarrage du conteneur `web` : après une mise à jour du code (pull, merge, changement de branche), un conteneur
déjà lancé garde l'ancien schéma et l'accueil peut afficher une erreur SQL. Relancez-le avec `docker compose up -d web` (le conteneur est
recréé si son image a changé, sinon `docker compose restart web`) pour rejouer les migrations.

## Tests et qualité

Chaque commande s'exécute dans Docker. Préfixe utilisé ci-dessous : `docker compose run --rm web`.

| Contrôle | Commande |
|----------|----------|
| Style (PER-CS 3.0) | `composer cs` (correction : `composer cs:fix`) |
| Analyse statique (niveau max) | `php bin/console cache:warmup && composer stan` |
| Frontières des modules | `composer deptrac` |
| Tests unitaires et d'intégration (4 processus) | `composer test` (séquentiel : `composer test:seq`) |
| Couverture (seuil 80 %, suite entière, 4 processus) | `composer test:cov` |
| Scénarios Behat (4 processus) | `composer behat` (séquentiel : `composer behat:seq`) |
| Tests de mutation (domaine) | `composer mutation` |
| Tout d'un coup | `composer quality` |
| Dockerfile | `docker run --rm -i hadolint/hadolint:v2.15.1 < Dockerfile` |

Les tests ont besoin de PostgreSQL (`docker compose up -d db`). `composer test`, `test:cov` et `behat` préparent
eux-mêmes une base par processus (`app_test1` à `app_test4`, `composer test:prepare`). Pour les commandes séquentielles
(`test:seq`, `behat:seq`), la base `app_test` se prépare ainsi :

```bash
docker compose run --rm web php bin/console doctrine:database:create --env=test --if-not-exists
docker compose run --rm web php bin/console doctrine:migrations:migrate --env=test --no-interaction
```

### Vérification mobile (TASK-248)

Playwright (Chromium) dans l'image officielle `mcr.microsoft.com/playwright:v1.66.1-noble`, service Compose `mobile` à la demande (profil `mobile`) : aucune dépendance dans `composer.json`. L'application doit tourner (`docker compose up -d web`, données fictives chargées).

```bash
Tools/verifier-mobile.sh                      # captures dans var/mobile/ (ignoré par git)
Tools/verifier-mobile.sh --forcer-defilement  # essai de non-régression : l'outil doit échouer
```

L'outil se connecte avec Camille, Dominique et l'Administrateur démo, parcourt connexion, accueils, projets, fiche, point hebdomadaire, historique, alertes, imports, correspondances et Mon compte, puis capture chaque écran à 375 et 1 470 px en clair et en sombre. Il sort en erreur (code 1) si une page défile horizontalement, si un badge ou une carte (`.badge`, `.panneau`, `.carte`, `.kpi`) déborde de son conteneur, si une réponse est en erreur (≥ 400, hors 403 signalé en information) ou, à 375 px, si une cible tactile visible fait moins de 44 px. Exceptions documentées dans `Tools/verifier-mobile.mjs` : liens en ligne dans un texte courant et lien d'évitement. Variables : `MOBILE_COMPOSE` (ex. `docker compose -p mon-projet`), `MOBILE_URL`, `MOBILE_CAPTURES`. Pas intégré à `composer quality` ni à la CI (durée d'environ 90 s, image de 1,5 Go, dépendance au réseau).

### Durée de `composer quality` (TASK-197 à TASK-199)

Mesures dans Docker (10 CPU, 16 Go), base et caches chauds, sur 1137 tests PHPUnit et 149 scénarios Behat. `composer quality`
enchaîne désormais `test:cov` (PHPUnit parallèle **avec** couverture pcov, une seule exécution) puis `behat:run`.

| Étape | Avant (séquentiel) | Après (4 processus) |
|-------|-------------------:|--------------------:|
| cs | 17 s | 17 s |
| stan | 12 s | 12 s |
| deptrac | 6 s | 6 s |
| styles-inline, etapes-behat, migrations-ctrl | 5 s | 5 s |
| PHPUnit sans couverture (`test`) | 164 s | 64 s |
| PHPUnit avec couverture (`test:cov`) | 186 s | 61 s |
| Behat | 55 s | 13 s |
| **`composer quality`** | **281 s** (avec couverture) | **105 à 132 s** (3 exécutions : 132, 105, 120 s) |

L'étape la plus longue était PHPUnit (59 % du total). Le `process-timeout` de Composer passe de 900 à 590 s.
Durée CI : à relever sur la première exécution de la branche (runner de 4 vCPU).

Parallélisation : `brianium/paratest` (dépendance de **développement** seulement, extension de PHPUnit qui lance un
processus par cœur et fusionne la couverture). Chaque processus a sa base (`TEST_TOKEN`, `dbname_suffix` de `doctrine.yaml`)
et son dossier de dépôts (`var/imports/testN`). Behat, qui n'a pas d'exécution parallèle native, est réparti par
`Tools/behat-parallele.sh` : les fichiers `.feature` sont distribués entre 4 processus Behat, un par base. Les tests restent
indépendants (aucun ordre imposé).

### Avant de pousser

```bash
Tools/verifier-avant-push.sh
```

Reproduit la CI : `KERNEL_CLASS` déclaré dans `phpunit.dist.xml`, fichiers requis par les tests versionnés et non ignorés,
puis, dans Docker, `importmap:install`, `asset-map:compile`, migration de la base de test, `composer quality`
et validation du YAML de statut (`.bmad/sprint-status.yaml`). Chaque étape échoue le script ; `.env.test` n'est plus déplacé.
Le script s'exécute sur l'hôte (il lance Docker) ; ses propres tests : `Tools/tests/verifier-avant-push.test.sh`.

#### Comparaison écran / maquette (TASK-310)

```bash
Tools/verifier-mobile.sh --maquette                                                    # tous les écrans de la liste
Tools/verifier-mobile.sh --maquette --ecran='Dominique:/staffing=dashboard-staffing'   # un écran précis (répétable)
```

Pour chaque écran, la maquette versionnée (`design/maquettes/<nom>.html` et `<nom>-sombre.html`, montées en lecture seule, sans réseau) et l'écran de l'application sont capturés à 1 470 px en clair et en sombre, puis posés côte à côte (maquette à gauche) dans `var/mobile/comparaison/`, avec `rapport.md` : titres de sections (h1 à h3), libellés de colonnes (`th` d'en-tête) et nombre de tuiles (grandes valeurs chiffrées) lus dans les deux pages, et leurs différences. Aucune comparaison pixel à pixel. `--ecran=<profil>:<chemin>=<maquette>` (`@projet/…` et `@alerte` sont résolus comme dans l'outil mobile) évite de modifier la liste du script : une lane compare son écran sans toucher aux fichiers partagés. Code 1 seulement si un écran ne peut pas être comparé (HTTP ≥ 400, maquette absente) ; les différences sont informatives : celles qui sont voulues vont dans « Écarts admis avec la maquette » de la fiche. Une maquette qui montre plusieurs états (liste, vide, erreur) répète ses libellés : ce bruit est attendu. Une lane se déclare terminée avec ce rapport joint. Tests : `Tools/tests/verifier-mobile.test.sh`.

#### Tableau « Comparaison à la maquette » dans la fiche (TASK-481)

Toute fiche de story d'écran (qui touche `templates/`, `assets/styles/` ou `src/**/Presentation/Web`) porte, sous `## Comparaison à la maquette`, un tableau
« Élément de la maquette | Livré | Écart admis et raison » (modèle : `project-management/templates/user-story.md`), rempli **avant la revue** et qui liste aussi
les écrans de la maquette non livrés. `Tools/fusionner-lane.sh` appelle `php Tools/verifier-tableau-maquette.php` sur les fiches de story modifiées par la lane
(après la porte du rapport de comparaison) et refuse la fusion si la lane ne modifie aucune fiche, si le tableau manque, s'il n'a aucune ligne ou une cellule vide ;
`--sans-tableau=<motif>` (note du PO) passe outre, journalisé dans `var/fusions.log`. Tests : `Tools/tests/verifier-tableau-maquette.test.sh`, `Tools/tests/fusionner-lane.test.sh`.

#### Arrêts du conteneur web (TASK-482)

`Tools/releve-arret-web.sh --projet <nom-compose> &` journalise dans `var/arrets-web.log` chaque arrêt du service `web` de développement
(`ExitCode`, `OOMKilled`, `FinishedAt`, évènement `docker events`). Essai de `ZEND_DONT_UNLOAD_MODULES=1` :
`docker compose -f compose.yaml -f compose.diagnostic-139.yaml up -d web`. Protocole et état du diagnostic du code 139 :
`project-management/sprints/sprint-9-sources_fiche_projet/diagnostic-139.md`. Test : `Tools/tests/releve-arret-web.test.sh`.

### Lanes parallèles et aperçu HTTP

```bash
Tools/creer-worktree-lane.sh lane-a feature/sprint-4-suivi_hebdo   # worktree basé sur la branche du sprint, contrôle merge-base
Tools/lancer-apercu.sh s4a 8181                                    # http://localhost:8181 (HTTP local, sans certificat)
docker compose -p s4a run --rm web php bin/console doctrine:fixtures:load --no-interaction --purge-with-truncate
Tools/lancer-apercu.sh --arreter s4a
```

Fusion d'une lane dans la branche du sprint, suivie de la vérification complète (TASK-309) :

```bash
Tools/fusionner-lane.sh lane/staffing                       # fusion --no-ff, puis Tools/verifier-avant-push.sh
Tools/fusionner-lane.sh --defaire-si-echec lane/staffing    # défait la fusion (reset --hard ORIG_HEAD) si la vérification échoue
```

À lancer depuis la branche du sprint, arbre propre. Conflit : arrêt, fusion laissée en cours. Vérification en échec :
arrêt avec le code de `verifier-avant-push.sh`, fusion conservée (jamais défaite automatiquement). Chaque fusion est
journalisée (date, branches, résultat) dans `var/fusions.log`. Ne fusionner la lane suivante qu'après un « OK ».

Fragments de changelog : `changelog.d/README.md`, assemblage `Tools/assembler-changelog.sh <version>`.

Tests des scripts : `Tools/tests/creer-worktree-lane.test.sh`, `Tools/tests/lancer-apercu.test.sh`,
`Tools/tests/fusionner-lane.test.sh`, `Tools/tests/assembler-changelog.test.sh`. Le contrôle
`composer etapes-behat` (`Tools/verifier-etapes-behat.php`) échoue si deux étapes Behat ont la même phrase.

## Contrat OpenAPI

```bash
docker compose run --rm --no-deps web php bin/console api:openapi:export --output=docs/openapi.json
```

Le fichier `docs/openapi.json` est versionné ; la CI l'exporte aussi en artefact. Les erreurs de l'API suivent la
RFC 9457 (`application/problem+json`).

## Accessibilité (axe-core)

Audit WCAG 2.2 AA (contrastes compris) des écrans, chacun dans le thème clair puis le thème sombre (US-021), avec Chrome headless partagé avec le conteneur web
(l'application doit tourner : `docker compose up -d web`) :

```bash
docker run -d --name chrome --network container:fabric2-web-1 --shm-size=1g chromedp/headless-shell:latest --ignore-certificate-errors "--remote-allow-origins=*"
docker run --rm --network container:fabric2-web-1 -v "$PWD/Tools/axe-audit.mjs:/in/axe-audit.mjs:ro" node:24-bookworm-slim \
  sh -c 'mkdir /w && cd /w && cp /in/axe-audit.mjs . && npm init -y >/dev/null && npm i --silent puppeteer-core axe-core && node axe-audit.mjs http://localhost:9222 https://localhost:8443'
docker stop chrome && docker rm chrome
```

## Organisation du code

`src/{Acces,Integration,Projet,Staffing,Shared}/{Domain,Application,Infrastructure,Presentation}` (architecture
hexagonale, [ADR-001](docs/adr/ADR-001-monolithe-modulaire.md)). Au sprint 1 : `Acces`, `Integration` (import), `Projet` (liste des projets), `Shared`, et les
entités `Staffing` (mapping seul, sans couche applicative encore).
Le domaine est du PHP pur : Deptrac l'impose (`deptrac.yaml`).

## Import Float (US-024)

Import quotidien des affectations depuis Float, **en lecture seule** ([ADR-010](docs/adr/ADR-010-connecteur-float.md)) : chaque jour à 06:00
(Europe/Paris) par le Scheduler, ou à la demande par `php bin/console app:importer-float`, `POST /api/v1/imports/float` ou le bouton de
l'écran Imports. Le worker doit consommer `scheduler_default` en plus de `async` (`messenger:consume scheduler_default async`).

### Import de l'export CSV « people » de Float (US-067)

Faute de jeton, l'import Float réel passe par un export CSV déposé par l'administrateur ([ADR-015](docs/adr/ADR-015-import-csv-float-people.md)) : source `float-people`.
L'API Float reste derrière `FLOAT_ACTIF` (désactivée) et, sans jeton, son import quotidien de 06:00 n'est plus lancé hors dev, test et demo.

1. Dans Float, ouvrir le planning « People », régler **12 semaines**, **sans filtre**, puis exporter en CSV.
2. Déposer le fichier (`POST /api/v1/imports`, champs `source=float-people`, `type=affectations`, puis le même fichier avec `type=absences`) ; l'écran Imports le fera à son tour (TASK-514).
3. Relier les noms inconnus à l'écran Correspondances (collaborateur = `Name`, projet = `Client / Project`) puis rejouer l'import.

Le fichier doit être en UTF-8, virgule, 10 Mo au plus ; la date d'export du préambule devient la fraîcheur de la source. Un export redéposé à l'identique ne crée aucun doublon.

### Contrôle périodique des alertes (US-056)

Toutes les heures, le même planning (`default`) déclenche le contrôle de tous les projets ([ADR-013](docs/adr/ADR-013-controle-alertes.md)) ; il s'enregistre dans `controle_alertes`
et `GET /api/v1/alertes/controle` (directeur et administrateur) dit s'il est en retard (aucun contrôle réussi depuis 24 h). Sans worker, ni l'import ni le contrôle ne tournent.
Commande exacte à superviser sur demo et en exploitation (le service `worker` de `compose.yaml` la lance déjà en développement) :

```bash
php bin/console messenger:consume async scheduler_default --time-limit=3600 --memory-limit=256M
```

Vérifier sur demo : `php bin/console debug:scheduler` liste deux déclencheurs (`every 1 day`, `every 1 hour`) et `SELECT termine_le, resultat FROM controle_alertes ORDER BY termine_le DESC LIMIT 3` montre une ligne par heure.
Le client réel n’est utilisé que si `FLOAT_API_TOKEN` est posé **et** `FLOAT_ACTIF=1` (comme `IA_ACTIVE`). Sinon, un adaptateur simulé (`fixtures/float/affectations.json`) répond en dev, test et demo : aucun appel réel, même si un jeton est posé ; l’écran Imports indique « Float simulé » ou « Float réel ». Dans tout autre environnement (prod), l’import est rejeté et journalisé.

### Vérifier les connecteurs réels (US-043)

`php bin/console app:verifier-connecteurs` (exploitation : sur demo, `railway run php bin/console app:verifier-connecteurs`) fait **un seul** appel en
lecture seule par connecteur : un GET d'une allocation chez Float (teste le jeton sans activer l'import, `FLOAT_ACTIF` n'est pas lu) et un appel
Anthropic de 8 jetons sur un texte fictif (quelques centimes). Sortie : « joignable », « refusé (401) », « refusé : facturation (400) », « injoignable (503) » ou « non configuré »
(aucun appel dans ce cas), avec la durée ; jamais le jeton, la clé ni le corps des réponses. Code retour non nul si un connecteur est refusé ou injoignable
(1), et 2 pour un refus de facturation : dans ce cas le réseau est bon, il faut approvisionner le compte Anthropic (console, crédits) puis relancer la commande.

## Import de données (US-002)

Un administrateur dépose un CSV au format commun ([docs/format-commun.md](docs/format-commun.md)) sur `/imports` ou par
`POST /api/v1/imports`. Le fichier est conservé hors webroot (`var/imports/<env>/`, nom généré) et traité par le service
`worker` (`messenger:consume async`), puis supprimé (sauf tant qu'une anomalie reste ouverte ou que l'écriture a échoué : il sert au rejeu).
Un import s'applique en une transaction (tout ou rien), un seul import est en cours par source (409 sinon) et redéposer le même
fichier (empreinte SHA-256) rejoue l'import sans doublon (US-004, US-005). Le jeu fictif `fixtures/csv/` s'importe dans l'ordre des préfixes
(clients, collaborateurs, projets, lots, temps, coûts par profil) avec la source `csv_everwin` (créée par `doctrine:fixtures:load`).
`doctrine:fixtures:load` importe aussi ce jeu (fixture `JeuFictifFixtures`) et saisit quelques restes à faire : sur la demo, PRJ-002 a un consommé de 2 personnes
(marge à terminaison masquée pour un CP), PRJ-003 de 6 personnes, et les projets en régie (PRJ-001, 004, 007, 010) n'ont pas de montant de contrat (marges « non calculables »).
Le worker doit voir le même dossier `var/` que le web : en production, un volume partagé ou un stockage objet sera nécessaire
(voir ADR-005, déploiement à faire par un humain).

## Projets (US-003)

`/projets` liste les projets du périmètre de la personne connectée avec leur consommé (somme des temps, en jours) :
un CP voit ses projets (`projet.chef_projet_code` = code de son profil), un DP tous, l'administrateur aucun (séparation des
rôles). `GET /api/v1/projets` et `/api/v1/projets/{id}` appliquent les mêmes droits (`ProjetVoter`) et la même requête.
Hors périmètre : 404 (écran) ou 404 problem+json (API), identique à celle d'un identifiant inexistant (US-065) ; 403 seulement pour qui voit le projet sans pouvoir agir (le directeur en écriture).

## Indicateurs d'un projet (US-006)

La fiche `/projets/{id}` et `GET /api/v1/projets/{id}/indicateurs` (mêmes droits, même `IndicateursProjetHandler`) donnent le vendu
(somme des budgets des lots, montant du contrat), le consommé (somme des temps), le reste à faire (dernière saisie de chaque lot),
l'atterrissage (consommé + reste à faire), la dérive (atterrissage − budget révisé, à défaut le vendu) et l'avancement, chacun avec sa
formule et ses termes. Les formules vivent dans `src/Statistiques/Domain` (une classe par indicateur, testées à 100 %). Un lot sans
reste à faire saisi laisse l'atterrissage, la dérive et l'avancement « non calculés ».

## Saisir le reste à faire (US-007)

Sur la fiche projet, chaque lot a son composant **SaisieResteAFaire** (Live Component, `symfony/ux-live-component`) : champ « Reste à faire
(jours) » (la virgule ou le point conviennent), commentaire facultatif et historique du lot, la saisie la plus récente en premier.
`POST` et `GET /api/v1/lots/{id}/restes-a-faire` font la même chose par l'API (même `SaisirResteAFaireHandler`, même droit
`PROJET_SAISIR_RESTE_A_FAIRE` : le CP sur ses projets ; le DP lit l'historique mais ne saisit pas). Une valeur négative ou non
numérique répond `422` (problème RFC 9457 qui nomme le champ `jours`), un lot d'un autre projet ou inconnu `404` (US-065).
L'historique est en ajout seul (déclencheur PostgreSQL) avec auteur et date. Le recalcul de l'atterrissage est celui de la lecture :
pas d'événement `ResteAFaireSaisi` tant que le fait du jour est recalculé à chaque lecture (voir le `shortcut` de `IndicateursProjetHandler`).
Le JavaScript du composant (Stimulus, importmap) n'est chargé que sur la fiche, sous un nonce de CSP (jamais `unsafe-inline`).

## Marges et masquage des coûts (US-008)

La fiche projet et `GET /api/v1/projets/{id}/indicateurs` ajoutent la **marge vendue** `(montant_contrat - cout_prevu) / montant_contrat`, la
**marge à terminaison** `(montant_contrat - cout_consomme - cout_reste_a_faire - achats) / montant_contrat` et l'**écart** entre les deux
(rouge, avec son libellé, au-delà de `app.marge.seuil_ecart_rouge` points, 5 par défaut), chacune avec sa formule et ses termes en euros. Le coût du
consommé vient des temps valorisés au tarif du **profil** (`cout_profil`, jamais par personne) ; le reste à faire est valorisé au coût journalier moyen du consommé.
Sans montant de contrat (nul ou absent), les marges sont « non calculables », sans division par zéro.

**Masquage** : si le consommé porte sur moins de `app.masquage.seuil_personnes` personnes (3 par défaut), un coût ou une marge à terminaison permettrait de déduire
le coût d'une personne. Pour le CP (et tout rôle autre que le directeur), `IndicateursProjetHandler` renvoie alors la marge à terminaison, ses termes en euros et l'écart
**vides, avec la raison**, avant toute sérialisation : écran et API ne reçoivent jamais la valeur. Le DP voit les valeurs. La marge vendue ne dépend d'aucun coût
individuel : elle reste visible. Limite assumée : à un seuil de 3, la différence entre deux lectures de 3 et de 4 personnes révèle un coût individuel
(`DeductionCoutIndividuelTest`) ; relever le seuil la ferme.

## Configuration

Les valeurs par défaut sans secret sont dans `.env.dist`. Les secrets réels (`APP_SECRET`, `DATABASE_URL` de
production) viennent des variables d'environnement ; `.env.local` est ignoré par Git.

| Variable | Rôle |
|----------|------|
| `APP_ENV` | `dev`, `test`, `demo` ou `prod`. La connexion par profil simulé est absente en `prod` (404). |
| `APP_SECRET` | secret Symfony, obligatoire |
| `DATABASE_URL` | PostgreSQL (base, sessions, file Messenger) |
| `TRUSTED_PROXIES` | proxy TLS de l'hébergeur ; obligatoire derrière un proxy (voir « Demo sur Railway ») |
| `FLOAT_API_TOKEN`, `FLOAT_ACTIF`, `FLOAT_API_CONTACT` | jeton de l'API Float, `FLOAT_ACTIF=1` pour l’utiliser (jeton absent ou `FLOAT_ACTIF` différent de `1` : adaptateur simulé en dev, test et demo seulement ; rejet de l’import ailleurs) et e-mail de contact envoyé dans le `User-Agent` ; jamais dans le dépôt |
| `DEMO_ACCES_UTILISATEUR`, `DEMO_ACCES_MOT_DE_PASSE_HASH` | barrière d'accès de la demo (voir « Demo sur Railway ») ; sans elles, aucune barrière |
| `IA_ACTIVE` | `1` active la synthèse IA du point hebdomadaire (US-025) ; absente ou autre, elle est coupée (503, bouton absent) |
| `IA_MODELE` | modèle de la synthèse, `claude-opus-5-6` par défaut |
| `ANTHROPIC_API_KEY` | clé de l'API Anthropic, lue par l'adaptateur réel seulement. Sans elle, l'adaptateur simulé répond (dev, demo) ; en test, il est toujours simulé. Jamais dans le dépôt |

## Déploiement

L'image de production se construit avec `docker build --target prod -t fabric2 .` : FrankenPHP, utilisateur non-root
(uid 10001), écoute sur le port `8080` en HTTP derrière le proxy TLS de l'hébergeur (variable `TRUSTED_PROXIES` à
renseigner pour que le cookie `Secure` soit émis). Au démarrage de la démonstration :
`php bin/console doctrine:migrations:migrate --no-interaction`, puis `doctrine:fixtures:load` avec `APP_ENV=demo`.
Le worker utilise la même image avec la commande `php bin/console messenger:consume async`.

**Demo sur Railway** (données fictives, voir [ADR-005](docs/adr/ADR-005-hebergement.md)) : projet `fabric2`, service
`web` construit depuis le `Dockerfile` à chaque merge sur `main`, avec PostgreSQL. La configuration du service est
décrite dans `.railway/railway.ts` (IaC Railway : `railway config plan` puis `railway config apply`). Les migrations s'exécutent avant chaque
déploiement ; `docker/demarrer-demo.sh` lance FrankenPHP et le consommateur Messenger dans le même conteneur, car le
dépôt CSV (`var/imports`) doit être lisible par les deux (un worker séparé exigera un stockage objet). Variables :
`APP_ENV=demo`, `APP_SECRET`, `DATABASE_URL` (référence au service PostgreSQL), `TRUSTED_PROXIES`, `DEFAULT_URI`.

`TRUSTED_PROXIES=REMOTE_ADDR` sur Railway : le conteneur n'est joignable que par le proxy de Railway, qui est donc le seul pair à
croire sur `X-Forwarded-Proto` et `X-Forwarded-For`. Sans lui, Symfony voit du HTTP (pas de HSTS, barrière d'accès qui refuse tout)
et l'adresse du proxy pour tous les visiteurs (les limiteurs de débit de la connexion et du dépôt d'import partageraient un seul compteur).

**Barrière d'accès de la demo.** La demo est publique ; devant toute l'application (sauf `/sante`, la sonde Railway), une
authentification HTTP basique s'active quand les deux variables `DEMO_ACCES_UTILISATEUR` et `DEMO_ACCES_MOT_DE_PASSE_HASH` sont
définies (et seulement avec `APP_ENV=demo`). Elle exige HTTPS et limite les échecs à 10 par minute et par adresse. Le hash est
un `password_hash` Argon2id ; pour le générer sans laisser le mot de passe dans l'historique du shell :

```bash
docker compose run --rm --no-deps web php -r '$mdp = trim(fgets(STDIN)); echo password_hash($mdp, PASSWORD_ARGON2ID, ["memory_cost" => 131072, "time_cost" => 3, "threads" => 1]), PHP_EOL;'
```

(taper le mot de passe puis Entrée), puis, dans les variables du service `web` de Railway : `DEMO_ACCES_UTILISATEUR` (le nom
d'utilisateur choisi) et `DEMO_ACCES_MOT_DE_PASSE_HASH` (le hash, qui commence par `$argon2id$`, sans guillemets). Aucun mot de
passe ni hash n'est dans le dépôt.
Données de démonstration, une fois après le premier déploiement :
`railway ssh --service web -- runuser -u app -- php bin/console doctrine:fixtures:load --no-interaction --purge-with-truncate`
(vide la base). `--purge-with-truncate` est requis : les clés étrangères entre modules ne sont pas mappées dans
Doctrine, la purge par `DELETE` les supprimerait dans le désordre. `runuser -u app` est requis : `railway ssh` ouvre
une session root, et le jeu fictif écrit dans `var/imports`, que le serveur web (utilisateur `app`) doit pouvoir lire
et écrire.

## Documentation

Backlog et sprints : `project-management/`. Décisions d'architecture : `docs/adr/`. Contrat OpenAPI : `docs/openapi.json`.
