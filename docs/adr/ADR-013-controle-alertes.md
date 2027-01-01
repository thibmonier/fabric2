# ADR-013 — Contrôle périodique des alertes, report et surveillance

- **Statut** : Accepté (validation finale du PO attendue sur la règle de levée du report)
- **Date** : 2027-01-01
- **Références** : US-054, US-055, US-056, FR-052, ADR-008 (moteur d'alertes), ADR-011 (Scheduler), décisions du PO du 01/01/2027 (sprint 8, questions 2 et 3)

## Contexte

Les alertes ne sont recalculées qu'à l'import Float ou à une saisie. Une absence d'alerte peut donc cacher un recalcul qui ne s'est plus produit.
Le chef de projet doit aussi pouvoir accuser réception d'une alerte ou la reporter sans la perdre de vue.

## Décision

### Contrôle périodique (US-056)

- Toutes les heures (`RecurringMessage::every('1 hour')`, même mécanisme que `PlanningImports`), `ControlerAlertesHandler` évalue **tous** les projets par `EvaluerReglesProjetHandler`.
  Un échec sur un projet n'arrête pas les autres.
- Chaque contrôle écrit une ligne de `controle_alertes` : `demarre_le`, `termine_le`, `projets_evalues`, `echecs`, `resultat` ∈ `reussi` (aucun échec), `partiel` (au moins un échec et au moins un projet évalué), `echec` (tous les projets en échec).
  Index `(termine_le DESC)`.
- **Surveillance** : le contrôle est en retard quand le dernier contrôle `reussi` date de **24 heures ou plus** (règle pure `ControleEnRetard`, horloge injectée ; 23 h 59 = à jour, 24 h = en retard).
  Un contrôle `partiel` ou `echec` ne compte pas comme réussi. Sans aucun contrôle réussi, le contrôle est en retard mais sans date inventée (« aucun contrôle enregistré »).
  Le retard est journalisé au niveau `critical` sans donnée personnelle (nombre d'heures seulement).
- Lecture : `GET /api/v1/alertes/controle` (dernier contrôle, résultat, `enRetard`), droit du directeur et de l'administrateur (`CONTROLE_ALERTES_VOIR`) ; le chef de projet reçoit 403.
  Le bandeau de l'accueil de l'administrateur (tâche UX) lira le même handler.

### Exploitation

Le Scheduler exige un worker qui consomme le transport `scheduler_default`, déjà requis pour l'import de 06:00 (ADR-011). Commande exacte, à lancer en service (supervisor, systemd ou conteneur dédié) :

```bash
php bin/console messenger:consume async scheduler_default --time-limit=3600 --memory-limit=256M
```

`--time-limit` fait redémarrer le worker chaque heure (le superviseur le relance). **À vérifier sur demo** avant la clôture du sprint : sans ce worker, ni l'import ni le contrôle ne tournent, et le bandeau de l'administrateur s'affichera au bout de 24 h, ce qui est le comportement voulu.
Symfony n'admet qu'un fournisseur par planning : `PlanningDefaut` (`#[AsSchedule('default')]`) regroupe les fournisseurs tagués `app.planning` (`PlanningImports`, `PlanningAlertes`), ce qui garde le worker et le transport `scheduler_default` existants.
Pas de `cron` : `dragonmantank/cron-expression` est absent des dépendances (pas de nouvelle dépendance pour ce besoin).

### Accusé de réception et report (US-054)

- Colonnes de `alerte` : `accusee_par`, `accusee_le` (accusé, conservé : l'alerte reste visible et **comptée**), `reportee_jusqu_au` (DATE, jour de Paris), `niveau_au_report`, `report_leve_le` (instant où l'aggravation a levé le report).
- **Report** : au plus 30 jours, strictement futur (bornes testées : 0 jour refusé, 1 et 30 acceptés, 31 refusé).
- **Levée du report** : le report est actif tant que le jour de l'horloge est **avant** `reportee_jusqu_au` ET que le niveau n'a pas dépassé `niveau_au_report`.
  - date atteinte : l'alerte réapparaît (« Reportée jusqu'au 12/01, de retour ») ; la colonne est conservée pour le libellé ;
  - aggravation (`actualiser` fait passer orange → rouge) : `EvaluerReglesProjetHandler` pose `report_leve_le` ; l'alerte réapparaît avec la mention « Aggravée depuis le report » ; une rétrogradation ultérieure ne ré-active pas le report ;
  - `DELETE /alertes/{id}/report` (levée à la demande) efface les quatre colonnes de report.
- **Visibilité** : les alertes à report actif sont exclues de l'accueil, de la liste et du compte du chef de projet ; elles figurent sous « Reportées ». Le directeur voit tout, reportées comprises. Le tri place les alertes non accusées avant les accusées à gravité égale.
- **Droit** : `ALERTE_TRAITER` (voter de projet) : le chef de projet responsable seulement ; le directeur lit sans traiter ; refus 403.

## Alternatives écartées

- Cron système : hors du cycle de vie Messenger déjà en place (même argument que l'ADR-011).
- Alerte « contrôle en retard » dans la table `alerte` : elle serait elle-même produite par le contrôle qu'elle surveille ; la surveillance est un calcul à la lecture sur la dernière ligne réussie.
- Supprimer le report à l'aggravation (sans `report_leve_le`) : le libellé « Aggravée depuis le report » serait perdu.

## Conséquences

- Une table et cinq colonnes ajoutées (migrations `Version2027010503…` et `Version2027010501…`, réversibles).
- 24 lignes par jour dans `controle_alertes` : aucune purge nécessaire à cette volumétrie (`shortcut`, à revoir au-delà de quelques années).
- Le contrôle horaire ré-évalue tous les projets : coût proportionnel au nombre de projets, acceptable pour une douzaine de projets.
