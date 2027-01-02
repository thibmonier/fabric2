# Sprint 9 — Sources et fiche projet

## Objectif du sprint

> « Le directeur lit une marge perdue unique, partagée par l'accueil et Finance ; le chef de projet navigue dans la fiche projet par onglets, confronte son staffing et son reste à faire profil par profil et ne voit plus les projets des autres (404) ; l'administrateur importe l'export CSV « people » de Float à la place de l'API, garde la dernière valeur connue quand une source manque et voit les écarts entre sources ; le directeur prépare son point CP / DP avec une IA simulée par défaut ; les écarts de la démonstration du sprint 8 sont corrigés »

## Informations

| Attribut | Valeur |
|----------|--------|
| Numéro | 9 |
| Identifiant | `sprint-9-sources_fiche_projet` |
| Début | 2027-01-04 |
| Fin | 2027-01-15 |
| Durée | 10 jours ouvrés |
| Capacité | 40 points |
| Engagé | 35 points fermes (8 nouvelles stories + US-059 reprise pour 2 points) |
| Hors engagement | US-071 (Everwin, 3 points), en attente d'un exemple d'export ; 38 points avec elle, sans dépasser la capacité |

## Stories sélectionnées

| Priorité | Story | Titre | FR | Epic | Pts | Tâches | Heures |
|---|---|---|---|---|---|---|---|
| 1 | US-065 | 404 hors périmètre sur tous les écrans et API du projet | FR-019 | EPIC-002 | 2 | 3 | 7 |
| 2 | US-059 (reprise) | Marge perdue unique : accueil (critiques + lien) et Finance (liste sous marge vendue) | FR-057, FR-004 | EPIC-004 | 2 | 6 | 16 |
| 3 | US-064 | Onglets de la fiche projet | FR-002, 006, 007, 040 | EPIC-002 | 5 | 6 | 18 |
| 4 | US-063 | Confrontation staffing / reste à faire par profil (+ saisie par lot et profil) | FR-042, FR-003 | EPIC-002 | 8 | 11 | 35 |
| 5 | US-067 | Import de l'export CSV « people » de Float | FR-022, 032, 020, 021, 031 | EPIC-006 | 5 | 10 | 26 |
| 6 | US-066 | Écarts de la démonstration du sprint 8 (5) | FR-058, 059, 040, 049 | EPIC-004 | 2 | 6 | 13 |
| 7 | US-068 | Dernière valeur connue si une source est indisponible | FR-055 | EPIC-006 | 3 | 6 | 15 |
| 8 | US-069 | Écarts entre sources | FR-056 | EPIC-006 | 3 | 7 | 19,5 |
| 9 | US-070 | Préparation du point CP / DP par l'IA | FR-054 | EPIC-006 | 5 | 9 | 28,5 |
| 10 (hors engagement) | US-071 | Adaptateur Everwin CSV, en attente d'un exemple d'export | FR-022, 020, 021 | EPIC-006 | 3 | 4 | 10 |
| — | Transverses | TASK-480 à 486 et 555 | rétro S8, clôture | — | — | 8 | 25 |
| | **Total** | | | | **38** | **76** | **213** |

Engagement ferme : **35 points**, 72 tâches, 203 h. Si la capacité baisse, débordent dans l'ordre : US-071, US-070, US-069.

US-059 est reprise (5 tâches existantes : 448, 450, 451 faites, 449 en cours, 452 à faire) avec 6 nouvelles tâches (TASK-502 à 507) ; la revue TASK-507 remplace TASK-449 et TASK-452.

## Tâches transverses

| Tâche | Titre | Estimation |
|-------|-------|------------|
| TASK-480 | Migrations appliquées automatiquement au démarrage de l'environnement local | 3 h |
| TASK-481 | Tableau « maquette → livré / écart admis » dans chaque fiche d'écran (action 2 de la rétro du sprint 8) | 3 h |
| TASK-482 | Diagnostic des plantages FrankenPHP (code 139) : relevé automatique à l'arrêt | 3 h |
| TASK-483 | Pré-clôture à mi-sprint : audits, mises à jour, optimisations, écarts aux maquettes | 4 h |
| TASK-484 | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3 h |
| TASK-485 | Pré-clôture finale avant la PR : audits, mises à jour, optimisations, écarts aux maquettes | 5 h |
| TASK-486 | Revue des actions de la rétro du sprint 8 | 1 h |
| TASK-555 | Démonstration du sprint sur demo après merge | 3 h |

## Décisions du PO

Décisions du 02/01/2027 après la revue du sprint 8 :

1. **Marge perdue (US-059)** : une seule règle de calcul de la marge perdue d'un projet, partagée par l'accueil et Finance. L'accueil du directeur garde le cumul des projets critiques, avec un lien vers la liste de tous les projets ; Finance montre la liste des projets sous leur marge vendue. Les deux chiffres portent le libellé de leur périmètre.
2. **Staffing du projet (US-063)** : faire la confrontation par profil de la maquette (graphique, tableau, encadré « Comment lire »), ce qui suppose un reste à faire ventilé par profil.
3. **Fiche projet (US-064)** : passer aux onglets de la maquette (Synthèse, Staffing, Temps, Point hebdomadaire, Échéancier).
4. **Hors périmètre (US-065)** : la fiche projet, le reste à faire, les notes, l'échéancier, le staffing et l'arbitrage répondent 404, comme les alertes, les risques et les temps.

Autres décisions :

- **Float** : l'API Float est remplacée par l'import de l'export CSV « people » de Float (US-067), le PO n'ayant pas de jeton API. US-043 sera close côté Float comme « remplacée par l'import CSV » et TASK-344 annulée (TASK-516). `FLOAT_ACTIF` reste désactivé ; l'essai Anthropic réussi reste consigné.
- **Everwin** : le PO fournira plus tard un exemple de l'export des temps passés par personne et par projet ; US-071 reste en attente, hors engagement.
- **Sprint 9** : dates 04/01 → 15/01/2027 (le sprint 8 a été clos le 02/01) ; périmètre « socle + paquet D » validé, ainsi que le découpage en stories.
- **Exports réels** : les exports réels (Float, Everwin) ne sont jamais versionnés ; fixtures fictives seulement (noms inventés).

## Réponses par défaut validées par le PO (02/01/2027)

1. **Reste à faire par profil** : saisie par lot ET profil (`profil_code` existe déjà) ; dernière saisie par (lot, profil) ; une saisie par profil remplace la saisie sans profil du lot ; l'historique sans profil reste « Non ventilé », jamais réparti. ADR-014.
2. **Onglets** : chaque onglet est une page à son adresse ; reste à faire, notes et arbitrage restent des blocs de l'onglet Synthèse.
3. **404** : l'écriture hors périmètre répond aussi 404 (pas 403).
4. **Marge perdue** : une règle (marge vendue − marge à terminaison, si inférieure) ; accueil = cumul des critiques + lien ; Finance = liste de tous les projets sous marge vendue ; libellé de périmètre sur chaque chiffre.
5. **Import CSV Float** : 8 h = 1 j ; semaines du lundi ; tout « ferme » (le CSV ne distingue pas le provisoire) ; colonne Task ignorée ; SCHEDULED et CAPACITY contrôlent sans être importées ; « Absence » et « SIRH » sans motif ; date d'export du préambule = fraîcheur. ADR-015.
6. **US-043** : close côté Float comme « remplacée par l'import CSV », TASK-344 annulée (TASK-516) ; l'essai Anthropic reste consigné. `FLOAT_ACTIF` reste désactivé.
7. **Dernière valeur connue** : source indisponible = dernier import en échec ou aucun depuis 48 h ouvrées (seuil en base).
8. **Écarts entre sources** : deux écarts (planifié sans temps, temps sans affectation), tolérance 0,5 j, 8 semaines passées.
9. **Préparation IA** : au plus 10 éléments, tous sourcés (note ou risque) sinon rejetés ; simulé par défaut, réel seulement avec clé et fonction activée ; aucun appel réel en test (garde d'architecture).
10. **Écart 2 de la démonstration** (nuage 8 sur 12) : légende nommant les projets absents et la raison.

## Maquettes à produire

Existantes et réutilisées : `fiche-projet*`, `staffing-projet*`, `staffing-projet-confrontation*` (clair, sombre, mobile), `fiche-projet-temps*`. Validation du PO avant chaque écran.

| Tâche | Story | Maquette | Heures |
|---|---|---|---|
| TASK-490 | US-064 | barre d'onglets sur point hebdomadaire et échéancier, 375 px | 2,5 |
| TASK-502 | US-059 | liste des projets sous marge vendue (Finance), tuile « Marge perdue » nommée | 2 |
| TASK-509 | US-067 | carte « Float (export CSV) » de l'écran Imports | 2 |
| TASK-523 | US-063 | saisie du reste à faire par lot et profil, états de la confrontation | 2,5 |
| TASK-533 | US-068 | bandeau « source indisponible, dernière valeur connue » | 2,5 |
| TASK-539 | US-069 | écran « Écarts entre sources » | 3 |
| TASK-546 | US-070 | préparation du point CP / DP | 4 |

Total 19 h, 7 maquettes, à lancer dès le jour 1 en parallèle du code : chaque écran attend sa validation.

## Lanes

| Lane | Contenu | Ordre dans la lane |
|---|---|---|
| T | transverses TASK-480 (migrations locales), 481 (tableau maquette → livré), 482 (diagnostic 139) | **fusionnée la première, jour 1**, sur la branche du sprint |
| A | fiche projet | US-065 → US-064 → US-066 (mêmes fichiers : `SousEcransProjetController`, `templates/projets/*`), 38 h |
| B | staffing par profil | US-063 : ADR, migration, domaine, lecture, API et saisie tout de suite ; la carte (TASK-530) attend les onglets de la lane A, 35 h |
| C | sources | US-067 → US-071 (bloquée), 36 h |
| D | accueil et intégration | US-059 → US-068 → US-069, 50,5 h |
| E | IA | US-070, écran après les onglets (`point_hebdo.html.twig`), 28,5 h |

**Ordre de fusion** : transverses → A (US-065, US-064) → C (US-067) → D (US-059) → E → D (US-068, US-069) → A (US-066) → B (US-063) → pré-clôture à mi-sprint (après US-065, 064, 059, 067) → mobile → pré-clôture finale → PR → démonstration.

Fichiers partagés à risque (une lane à la fois sur chacun) :
- `ProjetVoter` / `DroitProjets` : lanes A, B, E.
- `JeuFictifFixtures.php` : lanes B, C, D ; reprendre à chaque fusion.
- `Menu.html.twig` : lanes A, D.
- `docs/openapi.json` : toutes les lanes ; régénérer à chaque fusion.
- `config/services.yaml` : toutes les lanes.
- `CHANGELOG.md` : jamais, fragments `changelog.d/US-0xx.md`.

Règle d'exécution (rétro des sprints 7 et 8) : worktrees créés par `Tools/creer-worktree-lane.sh` depuis la tête de la branche ; après chaque fusion, `Tools/fusionner-lane.sh` puis vérification verte ; aucune lane d'écran sans rapport `comparaison-maquette` ni tableau « maquette → livré ».

## Risques

- **Volume** : 76 tâches, 213 h, dont 19 h de maquettes à valider ; US-063 (8 points) dépend des onglets de la lane A pour sa carte. Mitigation : BE et saisie d'abord, carte en fin de lane.
- **Everwin** : aucun exemple d'export ; les 10 h de US-071 sont provisoires et hors engagement.
- **Format CSV Float** : constaté sur un seul export (12 semaines, un seul fichier). Le PO valide 8 h = 1 j et « tout ferme ». Aucun export réel n'est versionné : fixtures fictives seulement.
- **Données personnelles** dans l'export (noms, notes d'absence) : notes non importées, rien dans les journaux, fichier supprimé après import.
- **Conflits de fusion** sur les fichiers listés ; la porte de comparaison et le tableau « maquette → livré » s'appliquent à chaque lane d'écran.
- **Migrations locales automatiques** : ne doivent pas s'appliquer sur demo (déjà migrée au déploiement) ; option `MIGRATIONS_AUTO=0`.
- **Plantages 139** : cause possiblement jamais trouvée ; le critère accepte trois arrêts relevés sans cause.
- **Contrôle horaire des alertes** : premier contrôle non constaté sur demo au sprint 8, à revérifier à la démonstration.
- **Dates** : le sprint 8 a été clos le 02/01 ; le sprint 9 garde 04/01 → 15/01.

## Validation des maquettes (02/01/2027)

Le PO valide les 68 artboards de la section « Sprint 9 : sources et fiche projet » du canvas (copies dans `design/maquettes/`), y compris : marge perdue 44,9 k€ sur Finance (9 projets sous leur marge vendue) et 35,4 k€ à l'accueil (3 projets critiques) dans le jeu fictif ; tuile « Marge perdue » seule maquettée sur l'accueil du directeur ; écran « Écarts entre sources » en deux listes empilées, cartes à 375 px ; profils d'exemple Dév. back, Dév. front, QA, UX / UI, Architecte ; plafond de 20 préparations par jour et libellés des états de la préparation du point ; dates d'exemple calées sur un « aujourd'hui » au 18/01.
