# TASK-406: Table controle_alertes (migration lane B)

## Métadonnées
- **ID**: TASK-406
- **US**: US-056
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-405
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Migration réversible `Version2027010503xxxx` : table `controle_alertes` (id, demarre_le, termine_le, projets_evalues, echecs, resultat) avec `CHECK` sur le résultat et index `(termine_le DESC)`. `Tools/verifier-migrations.php --plage=2027010503` vert.

## Fichiers à créer ou modifier

- `migrations/Version2027010503*.php`
- `src/Projet/Infrastructure/Doctrine/mapping/`
- `docs/format-commun.md`

## Critères de validation

- [ ] migration up/down/up
- [ ] contraintes testées
- [ ] `Tools/verifier-migrations.php --plage=2027010503` vert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
