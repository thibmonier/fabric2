# Sprint 8 — Alertes et dashboards

## Objectif du sprint

> « Le chef de projet accuse réception d'une alerte ou la reporte, l'accueil reste utile quand rien n'est en alerte et l'administrateur est prévenu si le contrôle des alertes s'arrête ; le directeur dispose du dashboard Projets, de filtres sur les trois dashboards et d'un accueil dont chaque chiffre est celui de son dashboard ; la fiche projet suit trois risques majeurs, confronte staffing et reste à faire et détaille les temps ; les écarts de la démonstration du sprint 7 et les constats mineurs des audits sont corrigés »

## Informations

| Attribut | Valeur |
|----------|--------|
| Numéro | 8 |
| Identifiant | `sprint-8-alertes_dashboards` |
| Début | 2027-01-04 |
| Fin | 2027-01-15 |
| Durée | 10 jours ouvrés |
| Capacité | 40 points |
| Engagé | 37 points (34 nouveaux + US-043 reportée) |

## Stories sélectionnées

| Story | Titre | Bloc PO | Epic | Pts | Tâches | Heures |
|---|---|---|---|---|---|---|
| US-051 | Corriger les écarts de la démonstration du sprint 7 | Reliquats | EPIC-005 | 3 | 8 | 16,5 |
| US-052 | Sonde : distinguer un refus de facturation | Reliquats | EPIC-006 | 1 | 3 | 4 |
| US-053 | Constats mineurs des audits du sprint 7 | Reliquats | EPIC-004 | 2 | 9 | 19,5 |
| US-043 | Float et IA à la réalité de demo (existante) | Reliquats | EPIC-006 | 3 | 1 | 1 |
| US-054 | Accuser réception d'une alerte ou la reporter (FR-049) | A | EPIC-004 | 3 | 10 | 29 |
| US-055 | Accueil utile quand rien n'est en alerte (FR-050) | A | EPIC-004 | 2 | 6 | 14,5 |
| US-056 | Surveiller le mécanisme d'alerte (FR-052) | A | EPIC-004 | 2 | 8 | 18,5 |
| US-057 | Dashboard Projets (FR-058) | B | EPIC-004 | 5 | 12 | 38,5 |
| US-058 | Filtres sur chaque dashboard (FR-059) | B | EPIC-004 | 3 | 7 | 21,5 |
| US-059 | Accueil du directeur construit à partir des dashboards (FR-057) | B | EPIC-004 | 2 | 5 | 13 |
| US-060 | Suivre au plus trois risques majeurs (FR-045) | C | EPIC-002 | 5 | 11 | 34,5 |
| US-061 | Confronter staffing prévu et reste à faire (FR-042) | C | EPIC-002 | 3 | 7 | 19,5 |
| US-062 | Détail des temps par personne, profil, lot, semaine (FR-040) | C | EPIC-002 | 3 | 8 | 24,5 |
| — | Transverses (TASK-377 à 383 et 479) | rétro S7, clôture | — | — | 8 | 24 |
| **Total** | | | | **37** | **103** | **278,5** |

Paquets PO : reliquats 6 + 3 (US-043), A 7, B 10, C 11 — conforme (34 nouveaux).

**US-043 reste bloquée côté Float** : TASK-344 (essai réel Float) n'est pas recréée et reste ouverte tant que le PO n'a pas de jeton Float valide ; `FLOAT_ACTIF` reste désactivé. Seule tâche ajoutée : consigner l'essai réel Anthropic réussi (crédit ajouté le 01/01), après US-052.

Tâches transverses : 3 actions de rétro du sprint 7 (worktrees depuis la tête et refus de base ancienne ; comparaison à la maquette en porte de fin de lane ; rapport d'audit en deux temps), pré-clôture à mi-sprint, vérification mobile 375 px, pré-clôture finale, revue des actions de rétro, démonstration sur demo (dernière, dépend de tout).

## Tâches transverses

| Tâche | Titre | Estimation |
|-------|-------|------------|
| TASK-377 | Worktrees depuis la tête de la branche du sprint, fusion refusée sur base ancienne | 3 h |
| TASK-378 | Comparaison à la maquette : porte de fin de lane | 3 h |
| TASK-379 | Rapport d'audit en deux temps : constats au premier tiers du budget de tours | 2 h |
| TASK-380 | Pré-clôture à mi-sprint : audits, mises à jour, optimisations, écarts aux maquettes | 4 h |
| TASK-381 | Vérification mobile des écrans livrés (375 px, clair et sombre) | 3 h |
| TASK-382 | Pré-clôture finale avant la PR : audits, mises à jour, optimisations, écarts aux maquettes | 5 h |
| TASK-383 | Revue des actions de la rétro du sprint 7 | 1 h |
| TASK-479 | Démonstration du sprint sur demo après merge | 3 h |

## Décisions du PO (planification du 01/01/2027)

Périmètre choisi par le PO : reliquats du sprint 7 et paquets A (alertes et accueil), B (dashboards) et C (fiche projet). Paquet D (sources et IA) et FR-053, FR-048, FR-060 reportés. Hors périmètre du PRD : e-mail, GitLab, avenants, pouls d'équipe.

Réponses aux questions ouvertes (validées par le PO) :

1. **Le 1er du mois (US-051)** : afficher le dernier mois qui a des temps, avec le mois nommé. Autre choix : laisser « Non disponible » et corriger seulement le jeu fictif.
2. **Accuser / reporter (US-054)** : report de 30 jours au plus ; l'alerte revient à la date, ou si son niveau dépasse celui du report ; une alerte accusée reste visible et comptée ; le directeur voit tout, reportées comprises.
3. **Contrôle périodique (US-056)** : toutes les heures, évaluant tous les projets, avec worker `scheduler_default` sur demo ; surveillance sur le dernier contrôle « réussi » ; bandeau sur l'accueil de l'administrateur (pas d'e-mail, FR-051 hors sprint).
4. **Échéances de l'accueil (US-055)** : les cinq prochaines sur 30 jours (jalons, facturation, actions, point hebdomadaire).
5. **Menu (US-057)** : décision du PO, les dashboards sont isolés des listes. Une section « Dashboards » regroupe « Dashboard projets », « Staffing et ressources » et « Finance », distincte de la liste « Projets ». Écart admis avec la maquette.
6. **Filtres (US-058)** : Projets = santé, type, client, chef de projet ; Staffing = horizon, profil + client, type ; Finance = période, client, type + chef de projet ; pas de mémorisation ; « Site » hors périmètre.
7. **Risques (US-060)** : libellé, gravité (faible, moyenne, élevée), une action, un responsable, une échéance ; au plus trois ouverts ; un risque clos ne compte plus.
8. **Date de fin résultante (US-061)** : semaine où le cumul ferme + provisoire atteint le reste à faire ; sinon « non couvert », sans extrapolation.
9. **« Temps non validés » (US-062)** : non modélisé par la source ; seuls les temps non saisis sont signalés.
10. **Masquage** : la marge est masquée comme ailleurs (`MasquageCouts`) et le CA produit est masqué pour l'administrateur (décision du PO du 01/01/2027, appliquée au sprint 7).
11. **Optimisations** (CI, image Alpine, Playwright) : examinées en pré-clôture, aucune tâche de livraison dédiée.

## Décisions du PO sur les maquettes (validation du 01/01/2027)

- Les 74 artboards de la section « Sprint 8 » du canvas sont validés tels quels (copies dans `design/maquettes/`).
- La section « Dashboards » du menu est visible pour le directeur **et l'administrateur** ; le chef de projet garde la seule liste « Projets ».
- Jeu fictif de l'US-061 : l'état « reste à faire non saisi » est couvert par les tests seulement, sans 13e projet (TASK-468 close ainsi).
- US-054 : une alerte qui s'aggrave après son report revient et garde la mention « Aggravée depuis le report » ; une rétrogradation ne réactive pas le report.

## Maquettes à produire

| Écran | Manquant | Tâche | Heures |
|---|---|---|---|
| Alertes (liste, détail, accueil CP) | accuser, reporter, états accusée/reportée/revenue, onglet « Reportées » | UX US-054 | 4 |
| Accueils sans alerte + accueil administrateur | échéances, dernier contrôle, bandeau « contrôle en retard » | UX US-055 | 3 |
| Dashboard Projets | sombre, mobile, aucun projet, marge masquée, nuage | UX US-057 | 4 |
| Filtres des dashboards | barre commune, puces, aucun résultat | UX US-058 | 2,5 |
| Fiche projet et point hebdomadaire | carte « Risques majeurs », formulaire, bandeau des actions échues | UX US-060 | 4 |
| Staffing du projet | confrontation staffing / reste à faire | UX US-061 | 3 |
| Détail des temps | sous-écran « Temps » | UX US-062 | 4 |
| En-tête de la coque | 375 px | UX US-053 | 1,5 |

Total 26 h, 8 maquettes. À faire valider dès le jour 1-2 : ~3 h de UX + 2 jours de FE/TEST en aval (~25 h par écran).

## Lanes

| Lane | Contenu | Ordre dans la lane |
|---|---|---|
| T | transverses 377 (base), 378 (porte), 379 (audit) | **fusionnée la première, jour 1** : les lanes suivantes en dépendent (actions de rétro 1 et 2) |
| A | US-052 → US-053 → US-051 → consignation US-043 | indépendante ; la tâche de menu de l'US-051 fusionne avant celle de l'US-057 |
| B | US-056 → US-054 → US-055 | ADR-013 puis migrations, plages `2027010501` (alerte) et `2027010503` (contrôle) |
| C | US-057 → US-058 → US-059 | maquette puis lecture ; US-059 fusionne après la lane B (accueil) |
| D | US-060 → US-061 → US-062 | migration plage `2027010502` (risque, puis index `temps`) ; maquettes d'abord |

Fichiers partagés à risque :
- `src/Shared/Presentation/Web/Coque/Menu.php` : lane A (`Staffing` sans projet) puis lane C (dashboard Projets). Ordre A, C.
- `docs/openapi.json`, `config/services.yaml`, `deptrac.yaml` : toutes les lanes ; régénérer l'OpenAPI à chaque fusion, attributs plutôt que déclarations à la main (rétro 7, « Arrêter »).
- `templates/accueil/chef_de_projet.html.twig`, `directeur.html.twig`, `AccueilController` : lanes B (US-054, 055), C (US-059), A (US-051). Ordre A, B, C.
- `FinanceController`, `RessourcesController`, `DbalFinanceLecture`, `DbalRessourcesLecture` : lane A (US-051) puis lane C (US-058).
- `templates/projets/voir.html.twig`, `SousEcransProjetController`, `PointHebdo*` : lane D seule ; `ProjetVoter` : lanes B et D (ajout d'attributs, conflit facile à résoudre).
- `JeuFictifFixtures.php` : toutes les lanes ; reprendre à chaque fusion, vérifier le point hebdomadaire de Camille (leçon de l'US-042).
- `CHANGELOG.md` : jamais, fragments `changelog.d/US-05x.md`.

Règle d'exécution (rétro du sprint 7) : worktrees créés par `Tools/creer-worktree-lane.sh` depuis la tête de la branche ; après chaque fusion, `Tools/fusionner-lane.sh` puis vérification verte ; aucune lane d'écran sans rapport `comparaison-maquette`.

## Risques

- **Volume** : 278,5 h pour 37 points (7,5 h/point, contre 7 au sprint 7) et 3 points de marge seulement ; si le retard s'installe à mi-sprint, retirer US-059 (2 pts) puis US-062 (3 pts), la clôture restant possible.
- **Maquettes** : huit maquettes à valider ; un retard de validation décale le chemin critique (UX → FE → TEST). Les produire dès le jour 1.
- **Contrôle périodique** : sans worker `scheduler_default` sur demo, le bandeau s'allume à 24 h et l'accueil dit « Aucun contrôle enregistré ». À vérifier au jour 1 de la lane B.
- **Migrations** : trois plages (`…501`, `…502`, `…503`) ; la dernière migration existante est `Version20270104020100`.
- **Masquage des coûts sur un nouvel écran** : le sprint 7 a laissé passer le CA produit sur Finance ; chaque story d'écran teste le masquage sur l'écran ET sur l'API.
- **Conflits de fichiers partagés** (menu, accueils, `openapi.json`, `services.yaml`, fixtures) : les actions 1 et 2 de rétro les encadrent, les mesurer.
- **Nouveau type de graphique (nuage)** : composant `Graphique` partagé par tous les dashboards ; test JS et axe-core obligatoires.
- **US-043** : TASK-344 bloquée côté Float (jeton) ; le sprint se clôt sans elle, à reporter au sprint 9.
- **Générateur** : `gen_sprint8.py` doit traiter US-043 (statut `in-progress`, pas `backlog`) comme cas particulier, ne pas exiger `status: "backlog"` pour elle, et vérifier `closed_date` du sprint 7.
