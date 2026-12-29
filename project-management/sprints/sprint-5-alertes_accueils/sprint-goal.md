# Sprint 5 — Alertes et accueils

## Objectif du sprint

> Chaque profil arrive sur un accueil qui montre ses alertes expliquées ou ses décisions à prendre, avec le rouge automatique, l'activité des 4 semaines et la facturation en retard ; les fichiers d'agrégation sont découpés par module et la suite de qualité tient sous 5 minutes.

## Informations

| Champ | Valeur |
|-------|--------|
| Numéro | 5 |
| Dates | 2026-12-29 → 2027-01-08 (8 jours ouvrés, 1er janvier férié) |
| Capacité | 40 points (vélocité des sprints 2 à 4 : 29, 56, 41) |
| Engagement | 28 points, 5 stories, 51 tâches, ~119 h |
| Statut | suivi dans `.bmad/sprint-status.yaml` |

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Implements |
|-------|----|-------|--------|------------|
| 1 | US-039 | Alimenter la carte « Facturation en retard » de l'accueil du directeur | 2 | FR-015 |
| 2 | US-016 | Moteur d'alertes et rouge automatique | 8 | FR-016 |
| 3 | US-017 | Accueil du chef de projet : alertes classées et expliquées | 8 | FR-012, FR-013, FR-014 |
| 4 | US-018 | Accueil du directeur : décisions à prendre | 5 | FR-015 |
| 5 | US-019 | Activité des 4 semaines suivantes et alertes de staffing | 5 | FR-017 |

US-039 reprend l'écart reporté de la revue du sprint 4 (carte « Facturation en retard » non alimentée).

## Tâches transverses (actions de la rétrospective du sprint 4)

| Tâches | Action |
|--------|--------|
| TASK-193 à 195 | Fichiers d'agrégation découpés par module : contextes Behat par motif, alias de dépôts par `#[AsAlias]`, `schema_filter` généré |
| TASK-196 | Plage d'horodatage de migrations par lane, `php -l` obligatoire après résolution de conflit |
| TASK-197 à 199 | `composer quality` sous 5 min avec couverture (paratest, accepté par le PO en dépendance de développement), délai Composer sous 600 s |
| TASK-200 | Revue des trois actions |

## Maquettes à produire et à faire valider avant intégration

- TASK-201 : accueil du directeur en thème sombre.
- TASK-219 : liste complète des alertes et détail d'une alerte, clair et sombre.

## Réponses retenues aux questions des fiches (validées par le PO le 2026-12-29)

- US-016 : règles = dérive, consommé au-delà du budget, échéance non facturée, point hebdomadaire manquant, reste à faire non actualisé ; pas d'alerte sur la marge. Une alerte se ferme seule quand sa cause disparaît. La santé calculée va dans une nouvelle colonne `sante_calculee` (`statut_calcule` porte déjà la complétude du fait).
- US-017 : l'accueil garde « Mes projets » et « À faire cette semaine » ; le lien d'action ouvre la page concernée.
- US-018 : un projet rouge est toujours une décision à prendre ; un orange déjà analysé par le CP reste dans « À surveiller » ; les arbitrages ouverts font partie des décisions.
- US-019 : seuils 10 % / 15 % en base ; pas de liste nominative ; alertes de staffing calculées à l'affichage, non enregistrées (la table `alerte` est liée à un projet) ; pas de table `fait_quotidien_personne` (`shortcut:` dans le code).
- Seuils du CDC §10 non validés par la finance : stockés en base, modifiables sans redéploiement.
- Hors périmètre : carte « Marge perdue à terminaison » (aucune story).

## Exécution

| Lane | Contenu |
|------|---------|
| T | Transverses, d'abord TASK-193 à 196 |
| B | US-016 puis US-017 |
| C | US-039 puis US-018 |
| D | US-019 |

`templates/accueil/directeur.html.twig`, `AccueilController` et `docs/openapi.json` sont touchés par US-039, US-018 et US-019 : fusion l'une après l'autre, `docs/openapi.json` régénéré après chaque fusion.

## Risques

| Risque | Probabilité | Impact | Mitigation |
|--------|-------------|--------|------------|
| US-016 (32 h) en retard, US-017 en dépend | Moyenne | Fort | Lane B lancée en premier ; US-019 tombe en premier si débordement |
| Tests instables avec la parallélisation (une base par processus) | Moyenne | Moyen | TASK-198 mesure 3 exécutions consécutives avant adoption |
| Seuils non validés par la finance | Haute | Moyen | Seuils en base, modifiables |
| Conflits de fusion sur l'accueil du directeur | Haute | Faible | Fusion séquentielle C puis D, `php -l` après résolution |

## Cérémonies

| Cérémonie | Format |
|-----------|--------|
| Planification | `/bear-workflow:start 5` (fait le 2026-12-29) |
| Revue | démonstration sur demo, `/bear-workflow:review 5` |
| Rétrospective | Starfish, `/bear-workflow:retro 5` |
