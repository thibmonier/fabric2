# TASK-378: Comparaison à la maquette : porte de fin de lane

## Métadonnées
- **ID**: TASK-378
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Action 1 de la rétro du sprint 7 (priorité haute). `Tools/fusionner-lane.sh` refuse toute lane qui modifie `templates/`, `assets/styles/` ou `src/**/Presentation/Web` sans `var/mobile/comparaison/<lane>/rapport.md` généré par `Tools/comparaison-maquette.mjs` sur la tête de la lane, clair et sombre, et qui ne liste pas ses écarts. Le rapport est joint à la revue de chaque story d'écran. Aucun contournement sans note du PO dans la fiche.

## Fichiers à créer ou modifier

- `Tools/fusionner-lane.sh`
- `Tools/comparaison-maquette.mjs`
- `Tools/tests/fusionner-lane.test.sh`
- `project-management/definition-of-done.md`

## Critères de validation

- [ ] 100 % des lanes d'écran fusionnées avec leur rapport
- [ ] lane d'écran sans rapport refusée (testé)
- [ ] règle consignée dans la DoD

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
