# TASK-121: Route et contrôleur Mon compte

## Métadonnées
- **ID**: TASK-121
- **US**: US-037
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-086
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`/mon-compte`, accès authentifié, données de `GET /api/v1/moi` (même source).

## Fichiers à créer ou modifier

- `src/Acces/Presentation/Web/`

## Critères de validation

- [ ] redirection si non connecté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
