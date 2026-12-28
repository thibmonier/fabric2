# TASK-009: API session et moi (POST/DELETE /api/v1/session, GET /api/v1/moi)

## Métadonnées
- **ID**: TASK-009
- **US**: US-001
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-008
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Opérations API Platform appelant les mêmes handlers que l'écran. Erreurs RFC 9457. La page de connexion de démonstration et POST /api/v1/session ne sont enregistrés que hors prod (404 en prod).

## Fichiers à créer ou modifier

- `src/Acces/Presentation/Api/`
- `src/Acces/Application/`

## Critères de validation

- [x] CA-4 : 404 en prod
- [x] CA-5 : 401 problem+json sans session

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
