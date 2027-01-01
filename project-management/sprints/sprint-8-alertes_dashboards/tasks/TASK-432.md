# TASK-432: Lecture DBAL du dashboard Projets (santé, dérive, marge, liste)

## Métadonnées
- **ID**: TASK-432
- **US**: US-057
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-431
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. Port `ProjetsDashboardLecture` (Statistiques/Domain) et `DbalProjetsDashboardLecture` sur le modèle de `DbalFinanceLecture` : une requête par famille (santé et faits par projet, consommé et reste à faire, marge, prochain jalon), sans sous-requête corrélée, filtres santé, type, client et chef de projet prévus dans la signature (US-058). `EXPLAIN` sur 100 000 lignes joint.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/ProjetsDashboardLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalProjetsDashboardLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/Requetes/`
- `tests/Integration/Statistiques/ProjetsDashboardLectureTest.php`

## Critères de validation

- [ ] CA-1, CA-4 et CA-7 en intégration PostgreSQL
- [ ] ≤ 5 requêtes, < 200 ms sur le jeu fictif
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
