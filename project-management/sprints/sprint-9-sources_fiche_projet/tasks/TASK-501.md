# TASK-501: Revue DoD, captures à 1 470 px et 375 px (US-066)

## Métadonnées
- **ID**: TASK-501
- **US**: US-066
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-500
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

comparaison côte à côte avec la maquette en clair et en sombre (`Tools/comparaison-maquette.mjs`, jointe à la lane) ; tableau « maquette → livré / écart admis » de la fiche rempli, 0 écart non listé.

## Fichiers à créer ou modifier

- `changelog.d/US-066.md`

## Critères de validation

- [ ] tableau « maquette → livré / écart admis » rempli
- [ ] captures claire et sombre jointes

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
