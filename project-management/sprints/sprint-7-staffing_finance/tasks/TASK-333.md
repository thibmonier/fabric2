# TASK-333: Revue DoD et fidélité US-045

## Métadonnées
- **ID**: TASK-333
- **US**: US-045
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 0,5h
- **Temps passé**: 0h
- **Depends on**: TASK-332
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

comparaison côte à côte avec la maquette en clair et en sombre (outil Playwright, `Tools/verifier-mobile.sh --maquette`), écarts listés dans la fiche.

## Fichiers à créer ou modifier

- `changelog.d/US-045.md`

## Critères de validation

- [ ] écart retiré de la fiche US-040
- [ ] captures jointes

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
