# Changelog

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/). Versionnement : [SemVer](https://semver.org/lang/fr/).

## [Unreleased]

### Fixed

- US-031, US-032 : revue visuelle des maquettes. Marge masquée en libellé court « Masquée » avec cadenas (motif dans une note sous le tableau), flèche de tri espacée du libellé, santé non calculée en pastille neutre (`Badge` état `neutre`), chef de projet et auteurs des saisies affichés par leur nom (port `NomsAffichage`, filtre Twig `nom_affichage`, code en repli).
- Le noyau accepte `APP_ENV=demo` (il le refusait : l'environnement demo ne pouvait pas démarrer).

### Changed

- US-031 : `GET /api/v1/projets` renvoie, par projet, un bloc `indicateurs` (vendu, reste à faire, atterrissage, dérive en jours et en %, marge à terminaison avec son statut et sa raison de masquage) et est trié par dérive décroissante (non calculable en dernier) au lieu du nom ; `docs/openapi.json` mis à jour. Le tri par défaut de l'écran est la dérive.
- `GET /api/v1/moi` et `POST /api/v1/session` renvoient aussi le `theme` de la personne (`clair` par défaut).
- Le nombre d'anomalies d'un import (suivi, liste, API) compte les anomalies **ouvertes** : une anomalie résolue au rejeu n'y figure plus mais reste listée.
- `phpunit.dist.xml` : `memory_limit` à 512 Mo (la suite approchait les 128 Mo par défaut) ; `composer behat` aussi.

### Added

- US-035 : accueils du chef de projet et du directeur conformes aux maquettes : titre éditorial, KPI de dérive (somme des atterrissages contre somme des budgets) et de marge à terminaison (pondérée par les montants des contrats) agrégés depuis les indicateurs de la fiche, projets à marge masquée exclus et signalés, tableau « Mes projets » (DP : tous les projets), sections Alertes, « À faire », staffing, finance et KPI facturé, temps saisis, décisions, intercontrat en état vide explicite ; « Marge perdue » réservée à qui voit les coûts.
- US-031 : liste des projets conforme à la maquette (carte, tableau à colonnes fixes avec défilement horizontal, client en sous-ligne, vendu, consommé, reste, atterrissage, dérive signée, marge finale) ; tri par dérive (`aria-sort`), « non calculable » toujours en dernier et sans couleur ; filtre `GET /projets?q=` sur le nom et le client ; marge masquée = motif, jamais de chiffre ; santé, 8 semaines et prochain jalon en état vide justifié.
- US-036 : connexion, accueil de l'administration, imports et correspondances dans la charte (composants `Carte`, `TitrePage`, `CarteKpi`, `Tableau`, `Bandeau`, `Badge`, nouveaux `BadgeImport`, `ResumeImports`) ; statuts d'import en icône + texte ; le suivi d'un import est un `<turbo-frame>` rafraîchi par le contrôleur Stimulus `suivi-import` tant que l'import est en cours. Comportements, `data-*` et tests existants conservés.
- US-037 : écran **Mon compte** (`/mon-compte`, authentifié, même source que `GET /api/v1/moi`) : identité, rôle, mode de connexion « Profil simulé » en lecture seule, thème (même POST que l'en-tête, retour sur l'écran) et déconnexion ; ni mot de passe ni e-mail. Composants partagés `Avatar` (initiales) et `Coque:SelecteurTheme`.
- US-029 : en-tête `Coque:Entete` des maquettes : recherche (GET `/projets?q=`), « Données fictives », sélecteur Clair/Sombre segmenté à icônes (POST et `data-turbo="false"` conservés), avatar d'initiales, nom et rôle en bouton à chevron ; menu utilisateur en `<details>` piloté par le contrôleur Stimulus `menu-utilisateur` (Échap ferme, focus rendu au bouton) avec « Mon compte » et « Se déconnecter » (POST + CSRF).
- US-034 : historique du reste à faire par lot dans un `turbo-frame` (`historique-lot`) alimenté par la route partielle `GET /projets/{id}/historique?lot=` ; sélecteur de lot en `radiogroup` accessible (coche + bordure), tableau Date / Valeur / Auteur, la saisie du même jour et du même auteur indique la valeur qu'elle remplace.
- US-033 : saisie du reste à faire en **tableau unique** (un seul Live Component `SaisieResteAFaire` pour tous les lots : dernière saisie, valeur enregistrée, champ en jours, bouton « Enregistrer » actif seulement si la valeur change grâce au contrôleur Stimulus `raf-modifie`, ligne « Total retenu », bandeau `role="status"`) ; les cartes KPI de la fiche se rafraîchissent sans rechargement par l'événement `resteAFaireEnregistre` ; même handler que l'API, le lot d'une action est vérifié contre les lots du projet (404 sinon). Le commentaire de saisie n'est plus proposé à l'écran (il reste dans l'API).
- US-032 : fiche projet conforme à la maquette. En-tête (titre, méta client · type · chef de projet, santé et jalon en état vide, action « Remplir le point hebdomadaire » désactivée), cartes KPI (Atterrissage avec la note « X consommés + Y restants, pour Z vendus » et la dérive, Marge à terminaison, Facturé indisponible, Avancement), section « Calcul de la marge » et blocs sans données en état vide ; marge masquée : « Masquée » et le motif, aucun euro dans le HTML ; `data-indicateur` et `data-detail` conservés ; cartes et calcul dans le Live Component `FicheIndicateurs`.
- US-030 : composants Twig anonymes de la charte (`Carte`, `TitrePage`, `CarteKpi`, `Badge`, `Tableau`, `ColonneTri`, `Bandeau`) avec un fichier CSS chacun ; KPI sans valeur = libellé d'absence (jamais « 0 »), badge icône + texte, `aria-sort`, `role="status"` ; tests de rendu et de contraste ≥ 4,5:1 dans les deux thèmes.
- US-028 : barre latérale de 232 px des maquettes, composant Twig `Coque:Menu` (entrées filtrées par `is_granted`, icônes SVG inline, entrée active en `aria-current`, survol, section d'administration sous un filet, repli sous 800 px avec cibles de 44 px).
- US-027 : fondations du front. Plus Jakarta Sans auto-hébergée (woff2 variable latin, licence OFL, `font-display: swap`) ; `app.css` découpé en un fichier par composant ; Turbo Drive (`symfony/ux-turbo`) sur toutes les pages, `importmap()` avec nonce partout, barre de progression stylée sans `<style>` injecté (CSP) ; `data-turbo="false"` sur thème, connexion et déconnexion ; `symfony/ux-twig-component` déclaré ; garde `composer styles-inline` (CI) contre tout `style=` dans `templates/` ; ADR-007.
- US-008 : **marge vendue**, **marge à terminaison** et **écart de marge** (rouge avec libellé au-delà de `app.marge.seuil_ecart_rouge`) sur la fiche projet et `GET /api/v1/projets/{id}/indicateurs` (`marges`), avec formule et termes en euros ; « non calculable » sans montant de contrat. Formules `MargeVendue`, `MargeATerminaison`, `EcartMarge`, `CoutResteAFaire` ; `PolitiqueMasquage` testée à 100 % sans mutant survivant.
- US-008 : **masquage des coûts individuels** : sous `app.masquage.seuil_personnes` personnes dans le consommé, la marge à terminaison, ses coûts et l'écart sont masqués avec la raison pour le CP, avant sérialisation (écran et API) ; le DP voit les valeurs ; tests de déduction par différence.
- US-008 : format commun : colonnes `cout_prevu` et `achats` (projets), `profil` (collaborateurs), type `couts_profil` ; migration réversible (`projet.cout_prevu`, `projet.achats`, `collaborateur.profil_code`, `cout_profil`) ; jeu fictif complété et fixture `JeuFictifFixtures` (restes à faire de démonstration).
- US-007 : saisie du reste à faire d'un lot. Composant **SaisieResteAFaire** (Live Component) sur la fiche projet avec l'historique du lot (plus récent en premier, jamais écrasé, auteur et date) et `POST`/`GET /api/v1/lots/{id}/restes-a-faire` (même handler, 422 sur le champ `jours`, 403 hors de son projet, 404) ; droit `PROJET_SAISIR_RESTE_A_FAIRE` (CP sur ses projets) ; contrat dans `docs/openapi.json`.
- US-007 : dépendance `symfony/ux-live-component` ; le JavaScript des composants est chargé sur la fiche sous un nonce de CSP par requête (pas de `unsafe-inline`) ; l'image de production exécute `importmap:install` avant `asset-map:compile`.
- US-006 : bloc **Indicateurs** de la fiche projet (vendu en jours et en euros, consommé, reste à faire, atterrissage, dérive, avancement) avec le détail de chaque formule ; « non saisi » et « non calculé » plutôt qu'une valeur trompeuse quand un lot n'a pas de reste à faire.
- US-006 : API `GET /api/v1/projets/{id}/indicateurs` (valeurs, formule et termes, mêmes droits `ProjetVoter` que l'écran, test de parité) ; contrat dans `docs/openapi.json`.
- US-006 : module `Statistiques` (formules `Atterrissage`, `Derive`, `Avancement` pures, testées à 100 % ; `RecalculerFaits`, `IndicateursProjet`) ; migration réversible (`reste_a_faire` en ajout seul, `projet.budget_jours_revise`, `fait_quotidien_projet`).
- US-021 : thème clair par défaut et thème sombre conservé. Le choix est enregistré par personne (`preference_utilisateur`), posé côté serveur sur `<html data-theme>` dès le premier rendu (sans flash, sans lien avec le mode du système), et se change par le sélecteur de la navigation (accessible au clavier, état actif marqué par une coche) ou par `PUT /api/v1/moi/preferences` (422 pour un thème inconnu).
- US-021 : `Tools/axe-audit.mjs` audite chaque écran dans les deux thèmes (contraste texte/fond ≥ 4,5:1) ; migration réversible.
- US-004 : correspondance des identifiants. Une référence introuvable (collaborateur, client, projet, lot) devient une anomalie `identifiant_inconnu` ; l'écran **Correspondances** (et le suivi d'import) relie la clé source à un objet de l'application ; une correspondance enregistrée relie les lignes des imports suivants.
- US-004 : API `GET` et `PUT /api/v1/correspondances` (422 si l'objet n'existe pas) et `GET /api/v1/imports/{id}/anomalies`, réservées à l'administrateur (403 pour le CP) ; contrat dans `docs/openapi.json`.
- US-004 : l'import garde son fichier tant qu'une anomalie reste ouverte ; au rejeu (`RejouerImportHandler`), une anomalie corrigée passe « résolue » et reste dans l'historique ; le nombre d'anomalies affiché est celui des anomalies ouvertes.
- US-004 : migrations réversibles (table `correspondance` UNIQUE (source, type, clé), colonnes de référence de `anomalie`, emplacement du fichier de `import`).
- US-005 : rejeu sans doublon. Un lot est identifié par l'empreinte SHA-256 de son fichier (`UNIQUE (source, empreinte)`) : redéposé à l'identique et sans anomalie ouverte, il passe « Déjà appliqué » sans rien écrire ; avec des anomalies ou rejeté, il est retraité sur le même import ; corrigé, seules les lignes modifiées sont réécrites.
- US-005 : bouton **Rejouer** sur le suivi d'import (même handler que le redépôt par l'API, accessible au clavier, protégé par jeton CSRF).
- US-005 : un second import pour une source dont un import est en cours est refusé (`409` problem+json ; index partiel « un seul import en cours par source »).
- US-005 : l'import s'écrit en une seule transaction : une erreur de base ou un fichier non UTF-8 en cours de route annule tout et passe l'import « rejeté » sans ligne partielle (lève le `shortcut` de US-002).
- US-005 : migration réversible (empreinte, statut `deja_applique`, index d'unicité).
- Outillage : `Tools/verifier-avant-push.sh` (reproduit la CI sans `.env.test`), consigne « rouge d'abord » dans la définition de terminé.
- Déploiement de l'environnement demo sur Railway : `.railway/railway.ts` (IaC : build Dockerfile depuis `main`, migrations avant chaque déploiement, sonde `/sante`) et `docker/demarrer-demo.sh` (web et consommateur Messenger dans le même conteneur).
- Squelette Symfony 8.2 sur PHP 8.6 et FrankenPHP, image Docker multi-étapes non-root, `compose.yaml` (web, worker Messenger, PostgreSQL 17).
- Outillage qualité : PHPStan niveau max, PHP-CS-Fixer (PER-CS 3.0), Deptrac, PHPUnit, Behat, Infection.
- Pipeline CI GitHub Actions (qualité, tests, audit des dépendances, hadolint, image, scan Trivy).
- Sonde `/sante` et en-têtes de sécurité HTTP de base.
- ADR-006 : PHP 8.6 retenu après le spike de compatibilité.
- US-001 : connexion par profil simulé (Camille CP, Dominique DP, administrateur) sur `/connexion`, uniquement hors production.
- US-001 : coque d'accueil (navigation, nom de la personne connectée, zone d'annonces ARIA) et accueils distincts CP, DP et administrateur.
- US-001 : API `POST` et `DELETE /api/v1/session`, `GET /api/v1/moi` ; erreurs au format RFC 9457 ; contrat dans `docs/openapi.json`.
- US-001 : sessions en PostgreSQL, cookie `HttpOnly`, `Secure`, `SameSite=Lax`, expiration après 30 minutes d'inactivité.
- Migrations réversibles : utilisateurs, sessions, file Messenger.
- US-002 : import CSV au format commun (clients, collaborateurs, projets, lots, temps) : écran Imports (dépôt, suivi avec statut en toutes lettres, lignes et anomalies) et API `POST /api/v1/imports` (202) et `GET /api/v1/imports/{id}`, réservés à l'administrateur.
- US-002 : traitement en tâche de fond (Messenger, transport Doctrine) par paquets de 500, upsert sur (source, `cle_source`), lignes invalides écartées en anomalies « format » ou « valeur », fichier supprimé après traitement.
- US-002 : `docs/format-commun.md` (un exemple par type) et jeu fictif `fixtures/csv/` (12 projets dont 3 pour `camille-cp`).
- US-002 : migration réversible des tables source, import, anomalie, client, projet, lot, collaborateur et temps.
- US-003 : écran `/projets` (tableau triable par projet, client ou consommé, consommé en jours au format français, projets terminés compris), page `/projets/{id}` et lien dans la navigation.
- US-003 : API `GET /api/v1/projets` et `GET /api/v1/projets/{id}` (401 sans session, 403 problem+json hors périmètre, 404 si inconnu) ; contrat dans `docs/openapi.json`.
- US-003 : `ProjetVoter` (`PROJET_VOIR`, `PROJETS_LISTER` ; refus par défaut) : CP sur ses projets, DP sur tous, administrateur aucun ; le périmètre filtre la requête SQL, une seule pour toute la liste (consommé = somme des temps).
