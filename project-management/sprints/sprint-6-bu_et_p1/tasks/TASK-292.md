# TASK-292: Source float_api (migration lane C)

## Métadonnées
- **ID**: TASK-292
- **US**: US-024
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Migration réversible `Version2026123103xxxx` : semence de la source `float_api` (libellé « API Float ») dans `source` ; `SourcesFixtures` alignées. Aucune table de plus.

## Fichiers à créer ou modifier

- `migrations/Version2026123103*.php`
- `src/Integration/Infrastructure/Fixtures/SourcesFixtures.php`

## Critères de validation

- [ ] migration up/down/up
- [ ] la source apparaît dans la liste des sources

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
