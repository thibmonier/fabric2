# US-053: Constats mineurs des audits du sprint 7

## Métadonnées
- **ID**: US-053
- **EPIC**: EPIC-004
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-018, FR-040
- **Dépend de**: US-046, US-047, US-048
- **Bloque**: -
- **Maquette de référence**: `design/maquettes/` : l'en-tête à 375 px est à produire (TASK UX) ; les autres écrans gardent leur maquette.
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** développeur de La Fabrique,
**je veux** que les lectures SQL des seuils utilisent l'horloge injectée et que les constats bas des audits du sprint 7 soient traités,
**afin** de des tests indépendants de la date du serveur et des écrans sans défaut mineur restant (règles 05 et 11).

## Écarts admis avec la maquette

- Ne sont repris que les constats encore présents dans le code au 01/01/2027 : les constats de sécurité 3 et 4 et les constats UX 1, 3, 4, 5, 7, 9 et 11 du sprint 7 sont déjà corrigés.
- L'en-tête mobile (constat UX 13) n'a pas de maquette à 375 px : produite en TASK UX, à valider par le PO.

## Critères d'Acceptation

### CA-1 (nominal) : Seuils lus à l'horloge injectée
```gherkin
GIVEN un seuil dont `valide_depuis` est demain selon l'horloge injectée mais hier selon le serveur
WHEN un écran lit les seuils
THEN le seuil n'est pas appliqué, dans les quatre lectures (fraîcheur, cibles de la BU, occupation, règles d'alerte)
```

### CA-2 (nominal) : Plafond de besoins par projet
```gherkin
GIVEN un projet qui porte déjà 20 besoins
WHEN un chef de projet en déclare un de plus
THEN la déclaration est refusée avec un message par l'écran comme par l'API (422)
```

### CA-3 (nominal) : Confirmation de l'import Float
```gherkin
GIVEN l'écran Imports
WHEN j'appuie sur « Lancer l'import Float »
THEN le bouton passe à « En cours », un message confirme le lancement avec un lien vers le suivi, et l'état se met à jour sans recharger la page
```

### CA-4 (nominal) : Libellés d'intercontrat alignés
```gherkin
GIVEN l'accueil du directeur et `/staffing`
WHEN je lis les trois tuiles d'intercontrat
THEN chacune nomme sa fenêtre (« semaine en cours », « semaine la plus exposée », « moyenne 4 semaines »)
```

### CA-5 (nominal) : En-tête à 375 px
```gherkin
GIVEN un écran à 375 px
WHEN la page s'affiche
THEN le titre de la page est visible sans défiler, thème et profil sont repliés dans un menu, la recherche sous une icône
```

### CA-6 (alternatif) : Finance sans donnée pour l'administrateur
```gherkin
GIVEN aucune donnée de finance sur la période
WHEN l'administrateur ouvre `/finance`
THEN l'état « Aucune donnée à afficher » de la maquette s'affiche, comme pour le directeur
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Infrastructure (DBAL) | Paramètre `:maintenant` fourni par `Horloge` dans quatre lectures, plus aucun `now()` dans `src/` |
| UI (Twig / Live Components) | Écran Imports, libellés des tuiles, en-tête de la coque, état vide de Finance |
| API (API Platform) | 422 RFC 9457 au-delà du plafond de besoins |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Audits du sprint 7 : `audit-securite-s7.md` (2), `audit-technique-s7.md` (6), `audit-ux-s7.md` (6, 12, 13) et la dette de `sprint-retro.md`. Le constat technique 5 (deux `match` de présentation) est consigné sans correction.

## Décisions du PO et réalisation (sprint 8)

- **Seuils** : quatre lectures à l'horloge injectée (paramètre `:maintenant`), plus aucun `now()` dans `src/`.
- **Plafond de besoins** : le plafond passe de 50 (constante) à 20, lu dans `seuil` (migration `Version20270105040100`, règle `besoins_par_projet`, 20 par défaut sans ligne). Le constat sur `Marge.php` était déjà corrigé : aucune ligne n'y dépasse 120 caractères.
- **Import Float** : cadre Turbo `source-float` rafraîchi par le contrôleur Stimulus `suivi-import` existant (aucun JavaScript nouveau) ; le message de lancement se déduit de l'état, il survit donc au rafraîchissement.
- **Intercontrat** : trois libellés nommant leur fenêtre ; le libellé de la tuile de la BU (« Intercontrat, semaine en cours ») est aussi celui de l'API.
- **Finance sans donnée pour l'administrateur** : le comportement était déjà correct (test ajouté) ; la carte unique « Aucune donnée à afficher » reste celle livrée au sprint 7 (la maquette montre une carte par bloc, écart à arbitrer).
- **Jeu fictif** : PRJ-008 et PRJ-009 passent chez les clients Alpha et Delta (six clients sous contrat).
- **En-tête à 375 px (CA-5, TASK-392 et TASK-393)** : fait par la lane C (maquettes `coque-mobile*` validées le 01/01/2027). Sous 600 px : barre de marque et deux icônes (recherche, menu), repli actif une fois le contrôleur Stimulus `entete-mobile` connecté (sans JavaScript tout reste visible), Échap referme, `aria-expanded` suit l'état. Écarts admis : le menu ouvert montre le panneau thème / profil / fraîcheur avant la navigation (ordre du balisage) ; « Mon compte » et « Se déconnecter » restent derrière le nom du profil (`details`) au lieu d'être listés d'emblée. Scénarios Behat de balisage (CA-5) dans `features/accueil/constats-mineurs-s7.feature` ; la mesure du titre sans défiler à 375 px n'est pas automatisée.

## Comparaison à la maquette

Rapport : `var/mobile/comparaison/s8-a/rapport.md` (ignoré par git, produit par `Tools/verifier-mobile.sh --maquette --lane=s8-a` sur la tête de la lane, clair et sombre). axe-core (WCAG 2.2 AA, clair et sombre) : 0 violation sur /accueil, /staffing et /finance du directeur, /accueil et /projets du chef de projet, /imports et /finance de l'administrateur.

Écarts constatés, tous liés aux données du jeu fictif ou à la maquette du sprint 7, aucun introduit par ces changements :
- /accueil du directeur : la maquette porte « Projets » et « Finance » et pas « Chiffres de la BU » ni « Décisions à prendre » (blocs livrés aux sprints 6 et 7, maquette `accueil-directeur` non mise à jour) ; la mention de repli n'apparaît que le 1er du mois sans temps et n'a pas de maquette.
- /staffing : titres et chiffres issus des données de la maquette (14 personnes, besoins non couverts) contre le jeu fictif (12 personnes, besoins couverts) ; mêmes écarts en sombre (maquette `dashboard-staffing-sprint7-sombre`, aucun écart propre au thème).
- /finance : idem pour les chiffres (jeu fictif : 5 clients = 90 %, après TASK-394) ; la maquette montre 5 tuiles, l'application 4 (« Reste à facturer » regroupé) ; mêmes écarts en sombre (maquette `dashboard-finance-sprint7-sombre`).
- /projets et /accueil du chef de projet : 3 projets dans le jeu fictif contre 4 dans la maquette, colonne « Prochain jalon » absente de l'application (écart du sprint 7).
- /imports : la maquette `imports-float` montre le tableau « Fichiers CSV » ; l'application ajoute le dépôt et les recalculs en échec.
- Non vérifié : la carte Float « En cours » n'a pas été capturée (aucun import en cours sur le jeu fictif) ; elle est couverte par `ImportsFloatEcranTest` et Behat.
