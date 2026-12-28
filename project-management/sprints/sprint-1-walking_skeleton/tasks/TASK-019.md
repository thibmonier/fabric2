# TASK-019: Tests Behat et parité des adaptateurs US-002

## Métadonnées
- **ID**: TASK-019
- **US**: US-002
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-018
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Scénarios CA-1 à CA-5 ; test d'intégration CA-2 : même lot par CsvSourceAdapter et par un adaptateur de test donne le même LotImport et les mêmes données ; import de 1 000 lignes sur PostgreSQL réel.

## Fichiers à créer ou modifier

- `features/integration/import.feature`
- `tests/Integration/Integration/`

## Critères de validation

- [ ] 5 critères verts
- [ ] parité des adaptateurs verte

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
