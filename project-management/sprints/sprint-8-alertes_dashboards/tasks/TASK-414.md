# TASK-414: Colonnes d'accusé de réception et de report sur alerte (migration lane B)

## Métadonnées
- **ID**: TASK-414
- **US**: US-054
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-405
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Migration réversible `Version2027010501xxxx` : `accusee_par`, `accusee_le`, `reportee_jusqu_au` (DATE) et `niveau_au_report` (même domaine que `niveau`) sur `alerte`, `CHECK` (report et niveau ensemble ou ensemble nuls), index partiel sur `reportee_jusqu_au` des alertes ouvertes. `Tools/verifier-migrations.php --plage=2027010501` vert.

## Fichiers à créer ou modifier

- `migrations/Version2027010501*.php`
- `src/Projet/Infrastructure/Doctrine/mapping/`
- `docs/format-commun.md`

## Critères de validation

- [ ] migration up/down/up
- [ ] contraintes testées
- [ ] `Tools/verifier-migrations.php --plage=2027010501` vert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
