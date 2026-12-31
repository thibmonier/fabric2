# TASK-356: Behat « Staffing et ressources », parité écran/API et performance

## Métadonnées
- **ID**: TASK-356
- **US**: US-046
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-351, TASK-354, TASK-355
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

CA-1 à CA-5 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; écran < 2 s (p95) et ≤ 12 requêtes SQL ; axe-core dans les deux thèmes ; contexte `StaffingBuContext`.

## Fichiers à créer ou modifier

- `features/staffing/ecran-staffing.feature`
- `tests/Behat/StaffingBuContext.php`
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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
