# TASK-404: Revue DoD, captures à 1 470 px et 375 px (US-051)

## Métadonnées
- **ID**: TASK-404
- **US**: US-051
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-403, TASK-378
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

comparaison côte à côte avec la maquette en clair et en sombre (`Tools/comparaison-maquette.mjs`, jointe à la lane), écarts listés dans la fiche.

## Fichiers à créer ou modifier

- `changelog.d/US-051.md`

## Critères de validation

- [ ] écarts listés dans la fiche
- [ ] captures claire et sombre jointes

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
