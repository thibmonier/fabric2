# TASK-195: schema_filter généré depuis les tables DBAL des modules

## Métadonnées
- **ID**: TASK-195
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Le `schema_filter` de `config/packages/doctrine.yaml` (13 tables en dur, 1 ligne de conflit par story) est remplacé par un filtre construit à partir de la liste des tables DBAL que chaque module déclare (constante `TABLES_DBAL` d'une classe d'Infrastructure du module, ou attribut sur les dépôts Dbal). Les migrations de `doctrine:migrations:diff` restent vides pour ces tables.

## Fichiers à créer ou modifier

- `config/packages/doctrine.yaml`
- `src/Shared/Infrastructure/Doctrine/FiltreSchemaDbal.php`
- `tests/Unit/Shared/Infrastructure/FiltreSchemaDbalTest.php`

## Critères de validation

- [ ] `doctrine.yaml` ne cite plus aucune table
- [ ] `doctrine:migrations:diff` ne propose rien sur la base actuelle
- [ ] test unitaire du filtre (table DBAL ignorée, table ORM conservée)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
