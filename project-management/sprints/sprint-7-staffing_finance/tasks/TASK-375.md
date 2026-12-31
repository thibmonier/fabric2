# TASK-375: Revue DoD et fidélité US-048

## Métadonnées
- **ID**: TASK-375
- **US**: US-048
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-374, TASK-310
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

comparaison côte à côte avec la maquette en clair et en sombre (outil Playwright, `Tools/verifier-mobile.sh --maquette`), écarts listés dans la fiche.

## Fichiers à créer ou modifier

- `changelog.d/US-048.md`
- `docs/openapi.json`

## Critères de validation

- [ ] écarts listés dans la fiche
- [ ] captures claire, sombre et mobile jointes

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
