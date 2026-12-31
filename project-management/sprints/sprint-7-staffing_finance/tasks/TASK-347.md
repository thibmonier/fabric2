# TASK-347: Index des lectures hebdomadaires et seuils du staffing (migration lane C)

## Métadonnées
- **ID**: TASK-347
- **US**: US-046
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-346
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Migration réversible `Version2027010401xxxx` : index `affectation(semaine)` et `absence(semaine)` (audit technique du sprint 6, constat 3), semences des seuils « sous-chargée » (80 %) et « surcharge » (100 %) dans `seuil`. `EXPLAIN` avant et après sur 100 000 lignes joint à la tâche ; `Tools/verifier-migrations.php --plage=2027010401` vert.

## Fichiers à créer ou modifier

- `migrations/Version2027010401*.php`
- `src/Projet/Infrastructure/Doctrine/DbalSeuilsRepository.php`
- `docs/format-commun.md`

## Critères de validation

- [ ] migration up/down/up
- [ ] seuils lus en base, aucun en dur
- [ ] `EXPLAIN` joint

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
