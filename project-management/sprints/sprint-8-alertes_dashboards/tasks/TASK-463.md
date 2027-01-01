# TASK-463: Revue DoD et fidélité US-060

## Métadonnées
- **ID**: TASK-463
- **US**: US-060
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-462, TASK-378
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

comparaison côte à côte avec la maquette en clair et en sombre (`Tools/comparaison-maquette.mjs`, jointe à la lane), écarts listés dans la fiche.

## Fichiers à créer ou modifier

- `changelog.d/US-060.md`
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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
