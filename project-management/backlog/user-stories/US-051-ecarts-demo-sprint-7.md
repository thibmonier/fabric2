# US-051: Corriger les écarts de la démonstration du sprint 7

## Métadonnées
- **ID**: US-051
- **EPIC**: EPIC-005
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-018, FR-017, FR-013
- **Dépend de**: US-044, US-046, US-048
- **Bloque**: -
- **Maquette de référence**: `chiffres-bu*.html`, `dashboard-staffing*.html`, `liste-projets*.html`, `dashboard-finance*.html`, `design/maquettes/`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** que les chiffres de la BU, du staffing, des projets et de la finance se lisent sans incohérence ni texte trompeur,
**afin** de faire confiance à ce que je lis le 1er du mois, dans « À traiter » et dans la liste des projets.

## Écarts admis avec la maquette

- Aucune maquette à produire : l'écart est entre l'application et des maquettes déjà validées.
- Le 1er du mois, la maquette des chiffres de la BU ne dit pas quel mois afficher faute de temps saisi : réponse par défaut, le dernier mois qui a des temps, avec le mois nommé (à confirmer).

## Critères d'Acceptation

### CA-1 (nominal) : Chiffres de la BU le 1er du mois
```gherkin
GIVEN le 1er janvier et aucun temps saisi en janvier
WHEN l'accueil du directeur s'affiche
THEN les tuiles montrent les chiffres de décembre avec la mention « Chiffres de décembre : aucun temps saisi en janvier », jamais « Non disponible » partout
```

### CA-2 (nominal) : « À traiter » cohérent avec les profils
```gherkin
GIVEN un profil annoncé « +15,50 j libres » sur S1 à S4 dans le tableau des profils
WHEN l'écran « Staffing et ressources » s'affiche
THEN « À traiter » ne dit pas qu'aucun profil n'est libre sur la même fenêtre, et chacun des deux blocs nomme sa fenêtre de semaines
```

### CA-3 (nominal) : Jours entiers dans la liste des projets
```gherkin
GIVEN un projet dont l'atterrissage est 37,99 j et la dérive 99,99 j
WHEN la liste des projets s'affiche
THEN le reste, l'atterrissage et la dérive sont lus « 38 j » et « 100 j », comme sur l'accueil
```

### CA-4 (nominal) : Poids des clients à l'échelle de 100 %
```gherkin
GIVEN quatre clients dont le premier pèse 42 % de l'activité
WHEN « Poids des clients » s'affiche
THEN la barre du premier occupe 42 % de la largeur et la somme des barres ne dépasse pas 100 %
```

### CA-5 (alternatif) : Texte de masquage limité aux coûts
```gherkin
GIVEN les coûts masqués pour l'administrateur
WHEN l'écran Finance s'affiche
THEN « les coûts sont réservés au directeur » n'apparaît que sous les colonnes et tuiles de coût ou de marge, jamais sous le CA produit
```

### CA-6 (alternatif) : Entrée « Staffing » sans projet consulté
```gherkin
GIVEN un chef de projet qui n'a consulté aucun projet
WHEN il clique sur « Staffing » dans le menu latéral
THEN il arrive sur le staffing de son premier projet, jamais sur la liste des projets
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Gabarits des chiffres de la BU, de `/staffing`, de la liste des projets et de Finance, entrée du menu |
| API (API Platform) | Aucun changement de contrat, sauf le mois affiché des chiffres de la BU (`mois`, `repli`) ajouté à `GET /api/v1/bu/chiffres` |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Les six écarts de `sprint-7-staffing_finance/sprint-review.md` (Démonstration). Aucun changement de schéma.

## Décisions du PO et réalisation (sprint 8)

- **Le 1er du mois** : décision du PO (planification du 01/01/2027), le dernier mois qui a des temps est affiché avec le mois nommé. Réalisé : repli sur les six derniers mois cherchés dans la lecture déjà faite ; une seule lecture de plus, et seulement quand le mois courant est vide. L'API donne `mois` (présenté) et `repli` (mois courant sans temps) ; un `mois` demandé explicitement n'est jamais remplacé.
- **« À traiter »** : règle consignée dans l'ADR-012 (fenêtre S1 à S4 nommée dans chaque bloc ; personne entièrement libre, sinon les jours libres du tableau).
- **Jours entiers** : reste et atterrissage de la liste des projets et de l'accueil du chef de projet ; consommé et vendu gardent leurs décimales.
- **Texte de masquage** : motif propre au CA produit (« Masqué : le CA produit est réservé au directeur de projets »), le texte des coûts reste sous la marge.
- **Menu** : « Staffing » et « Fiche projet » ouvrent le projet désigné par la règle du « Point hebdomadaire » (une seule recherche par affichage, aucune quand un projet a été consulté).

## Comparaison à la maquette

Rapport : `var/mobile/comparaison/s8-a/rapport.md` (ignoré par git, produit par `Tools/verifier-mobile.sh --maquette --lane=s8-a` sur la tête de la lane, clair et sombre). axe-core (WCAG 2.2 AA, clair et sombre) : 0 violation sur /accueil, /staffing et /finance du directeur, /accueil et /projets du chef de projet, /imports et /finance de l'administrateur.

Écarts constatés, tous liés aux données du jeu fictif ou à la maquette du sprint 7, aucun introduit par ces changements :
- /accueil du directeur : la maquette porte « Projets » et « Finance » et pas « Chiffres de la BU » ni « Décisions à prendre » (blocs livrés aux sprints 6 et 7, maquette `accueil-directeur` non mise à jour) ; la mention de repli n'apparaît que le 1er du mois sans temps et n'a pas de maquette.
- /staffing : titres et chiffres issus des données de la maquette (14 personnes, besoins non couverts) contre le jeu fictif (12 personnes, besoins couverts) ; la maquette `dashboard-staffing-sprint7` n'a pas de variante sombre, le sombre n'est donc pas comparé (axe-core couvre les contrastes).
- /finance : idem pour les chiffres (jeu fictif : 5 clients = 90 %, après TASK-394) ; la maquette montre 5 tuiles, l'application 4 (« Reste à facturer » regroupé) ; pas de variante sombre de `dashboard-finance-sprint7`.
- /projets et /accueil du chef de projet : 3 projets dans le jeu fictif contre 4 dans la maquette, colonne « Prochain jalon » absente de l'application (écart du sprint 7).
- /imports : la maquette `imports-float` montre le tableau « Fichiers CSV » ; l'application ajoute le dépôt et les recalculs en échec.
- Non vérifié : la carte Float « En cours » n'a pas été capturée (aucun import en cours sur le jeu fictif) ; elle est couverte par `ImportsFloatEcranTest` et Behat.
