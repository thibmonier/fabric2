# TASK-045: API des préférences

## Métadonnées
- **ID**: TASK-045
- **US**: US-021
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-044
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`PUT /api/v1/moi/preferences` (thème `clair` ou `sombre`, 422 sinon) ; `GET /api/v1/moi` expose le thème.

## Fichiers à créer ou modifier

- `src/Acces/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-3 et CA-4 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
