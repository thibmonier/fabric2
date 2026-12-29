# TASK-172: Table note et index plein texte

## Métadonnées
- **ID**: TASK-172
- **US**: US-014
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`Note` (type note/décision/action, contenu, auteur, date), colonne `tsvector` française et index GIN ; migration réversible.

## Fichiers à créer ou modifier

- `src/Projet/Domain/`
- `src/Projet/Infrastructure/Doctrine/`
- `migrations/`

## Critères de validation

- [ ] migration up/down/up
- [ ] index utilisé (EXPLAIN)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
