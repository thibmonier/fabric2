# TASK-439: Behat « Dashboard Projets », parité écran/API et performance

## Métadonnées
- **ID**: TASK-439
- **US**: US-057
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-434, TASK-437, TASK-438
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-7 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; écran < 2 s (p95) et ≤ 12 requêtes SQL ; axe-core dans les deux thèmes ; coûts masqués vérifiés sur l'écran ET sur l'API (contexte `DashboardProjetsContext`).

## Fichiers à créer ou modifier

- `features/dashboard/dashboard-projets.feature`
- `tests/Behat/DashboardProjetsContext.php`
- `tests/Integration/Parite/`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
