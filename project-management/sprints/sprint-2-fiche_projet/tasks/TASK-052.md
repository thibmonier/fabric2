# TASK-052: API des indicateurs

## Métadonnées
- **ID**: TASK-052
- **US**: US-006
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-051
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`GET /api/v1/projets/{id}/indicateurs` : valeurs, formule et termes ; `ProjetVoter`.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-3 côté API

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
