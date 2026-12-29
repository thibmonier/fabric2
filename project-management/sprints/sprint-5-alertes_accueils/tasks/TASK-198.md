# TASK-198: Paralléliser PHPUnit et Behat

## Métadonnées
- **ID**: TASK-198
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-197
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Exécuter les tests PHPUnit en parallèle (processus avec une base de test par processus : `TEST_TOKEN`) et répartir les scénarios Behat en suites par dossier de `features/` lancées en parallèle ; dépendance de développement la plus légère possible, justifiée dans le README. Les tests restent indépendants (pas d'ordre imposé).

## Fichiers à créer ou modifier

- `composer.json`
- `phpunit.dist.xml`
- `behat.dist.php`
- `tests/bootstrap.php`
- `compose.yaml`
- `.github/workflows/ci.yml`

## Critères de validation

- [ ] suite PHPUnit et Behat verte en parallèle, 3 exécutions consécutives sans test instable
- [ ] gain mesuré par rapport à la référence

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
