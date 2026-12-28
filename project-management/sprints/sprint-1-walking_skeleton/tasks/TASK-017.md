# TASK-017: ImportVoter et API imports

## Métadonnées
- **ID**: TASK-017
- **US**: US-002
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-016
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`ImportVoter` (administrateur seul, refus par défaut). POST /api/v1/imports en multipart (202) et GET /api/v1/imports/{id}, mêmes handlers que l'écran, erreurs RFC 9457.

## Fichiers à créer ou modifier

- `src/Acces/Infrastructure/Security/ImportVoter.php`
- `src/Integration/Presentation/Api/`

## Critères de validation

- [x] 202 au dépôt, 422 fichier invalide, 403 hors admin

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
