# TASK-162: Cotations dans l'API du point

## Métadonnées
- **ID**: TASK-162
- **US**: US-012
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-161
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Cotations et justification dans `POST .../points-hebdo` et la lecture, erreurs RFC 9457 par champ.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] 422 avec message sur le champ

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
