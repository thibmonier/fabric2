# TASK-031: Entité Correspondance et migration

## Métadonnées
- **ID**: TASK-031
- **US**: US-004
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Entité Correspondance (module Integration) : source, type d'objet, clé source, identifiant interne, auteur et date ; `UNIQUE (source_id, type_objet, cle_source)` ; migration réversible.

## Fichiers à créer ou modifier

- `src/Integration/Domain/`
- `src/Integration/Infrastructure/Doctrine/`
- `migrations/`

## Critères de validation

- [ ] contrainte d'unicité testée
- [ ] migration up/down/up

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
