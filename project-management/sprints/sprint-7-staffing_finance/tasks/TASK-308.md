# TASK-308: CHANGELOG en fragments assemblés en fin de sprint

## Métadonnées
- **ID**: TASK-308
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Action 1 de la rétro du sprint 6. Un fichier par story dans `changelog.d/` (`US-042.md`…), format Keep a Changelog (catégories Ajouté, Modifié, Corrigé), plus `Tools/assembler-changelog.sh` qui les range dans `CHANGELOG.md` sous la version du sprint puis les supprime. Aucune lane ne touche `CHANGELOG.md` avant l'assemblage. Test shell dans `Tools/tests/` comme les autres outils. Aucune dépendance.

## Fichiers à créer ou modifier

- `changelog.d/README.md`
- `Tools/assembler-changelog.sh`
- `Tools/tests/assembler-changelog.test.sh`
- `CHANGELOG.md`
- `project-management/definition-of-done.md`

## Critères de validation

- [ ] 0 conflit de `CHANGELOG.md` sur les fusions de lanes du sprint
- [ ] script testé (fragments vides, catégories mélangées)
- [ ] règle consignée dans la DoD

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
