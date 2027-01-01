# TASK-446: Behat des filtres, cohérence totaux / graphiques et parité écran/API

## Métadonnées
- **ID**: TASK-446
- **US**: US-058
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-444, TASK-445
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-6 ; pour chaque dashboard et chaque filtre, les totaux, la série du graphique et les lignes du tableau portent le même ensemble (test d'intégration de cohérence) ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/dashboard/filtres.feature`
- `tests/Behat/FiltresDashboardContext.php`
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
