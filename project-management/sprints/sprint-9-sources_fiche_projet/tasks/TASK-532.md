# TASK-532: Revue DoD et fidélité US-063

## Métadonnées
- **ID**: TASK-532
- **US**: US-063
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-531
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

comparaison côte à côte avec la maquette en clair et en sombre (`Tools/comparaison-maquette.mjs`, jointe à la lane) ; tableau « maquette → livré / écart admis » de la fiche rempli, 0 écart non listé. La fiche US-061 est complétée par un renvoi vers l'US-063 pour les écarts levés.

## Fichiers à créer ou modifier

- `changelog.d/US-063.md`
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
