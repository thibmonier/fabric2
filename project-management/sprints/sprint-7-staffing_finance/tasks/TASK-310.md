# TASK-310: Comparaison écran / maquette dans chaque lane (Playwright)

## Métadonnées
- **ID**: TASK-310
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Action 3 de la rétro du sprint 6 (priorité haute). Étendre `Tools/verifier-mobile.mjs` d'un mode `--maquette` : pour chaque écran de la liste, capturer la maquette HTML versionnée (`design/maquettes/…`) et l'écran de l'application, aux mêmes dimensions (1 470 px), en clair et en sombre, et les poser côte à côte dans `var/mobile/comparaison/`. Le script compare aussi la structure : titres de sections, libellés de colonnes et nombre de tuiles lus dans les deux pages, et liste les différences (aucun test pixel à pixel, trop instable). Une lane ne se déclare terminée qu'avec ce rapport joint.

## Fichiers à créer ou modifier

- `Tools/verifier-mobile.mjs`
- `Tools/verifier-mobile.sh`
- `Tools/tests/verifier-mobile.test.sh`
- `README.md`
- `project-management/definition-of-done.md`

## Critères de validation

- [ ] rapport de comparaison par écran avec captures côte à côte, clair et sombre
- [ ] différences de titres, colonnes et tuiles listées
- [ ] mode d'emploi dans le README et la DoD

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
