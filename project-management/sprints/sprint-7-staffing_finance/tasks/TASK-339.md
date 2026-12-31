# TASK-339: Contrat de l'API Float confronté à sa documentation publique

## Métadonnées
- **ID**: TASK-339
- **US**: US-043
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Le TASK-288 du sprint 6 n'a pas pu lire la documentation (ADR-010, §Contexte : la page de référence se charge côté navigateur). Relire la référence officielle de l'API Float avec un navigateur ou son fichier OpenAPI s'il est publié : version, authentification Bearer, en-tête `User-Agent` avec `FLOAT_API_CONTACT`, nom exact de la ressource des allocations (`allocations` ou `tasks`), noms des champs, valeurs de `status`, pagination (`page`, `per-page`, en-têtes de total). Mettre à jour l'ADR-010 et les correspondances de champs ; sans accès à la page, le consigner dans l'ADR et laisser la sonde (tâche suivante) trancher.

## Fichiers à créer ou modifier

- `docs/adr/ADR-010-connecteur-float.md`
- `docs/format-commun.md`
- `src/Integration/Infrastructure/Float/AllocationsFloatJson.php`
- `src/Integration/Infrastructure/Float/FloatHttpAffectations.php`
- `tests/Unit/Integration/Infrastructure/Float/`

## Critères de validation

- [ ] mappage champ à champ confronté à la source ou écart consigné
- [ ] tests du mappage mis à jour
- [ ] ADR-010 à jour

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
