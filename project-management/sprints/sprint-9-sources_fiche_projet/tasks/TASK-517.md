# TASK-517: Revue DoD et fidélité US-067

## Métadonnées
- **ID**: TASK-517
- **US**: US-067
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-515, TASK-516
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

comparaison côte à côte avec la maquette en clair et en sombre (`Tools/comparaison-maquette.mjs`, jointe à la lane) ; tableau « maquette → livré / écart admis » de la fiche rempli, 0 écart non listé.

## Fichiers à créer ou modifier

- `changelog.d/US-067.md`
- `docs/openapi.json`

## Critères de validation

- [ ] tableau « maquette → livré / écart admis » rempli
- [ ] captures claire, sombre et mobile jointes

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
