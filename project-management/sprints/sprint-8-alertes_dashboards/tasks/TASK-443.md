# TASK-443: Filtres client, type et chef de projet dans les trois lectures DBAL

## Métadonnées
- **ID**: TASK-443
- **US**: US-058
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-442, TASK-432
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. Appliquer les filtres dans les requêtes (jamais en mémoire) de `DbalProjetsDashboardLecture`, `DbalFinanceLecture` (ajout du chef de projet) et `DbalRessourcesLecture` (ajout du client et du type via `affectation.projet_id`), totaux et séries calculés sur le même ensemble filtré. `EXPLAIN` sur 100 000 lignes joint.

## Fichiers à créer ou modifier

- `src/Statistiques/Infrastructure/Doctrine/DbalProjetsDashboardLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalFinanceLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalRessourcesLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/Requetes/`
- `tests/Integration/Statistiques/`

## Critères de validation

- [ ] CA-1, CA-2, CA-3 et CA-6 en intégration PostgreSQL
- [ ] ≤ 6 requêtes par écran
- [ ] `EXPLAIN` joint

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
