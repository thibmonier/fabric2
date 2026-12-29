# TASK-213: Statut calculé et liste des alertes dans l'API

## Métadonnées
- **ID**: TASK-213
- **US**: US-016
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-210
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`GET /api/v1/projets` et la fiche exposent `statut_calcule` ; `GET /api/v1/alertes` (alertes ouvertes du périmètre) ; voters, erreurs RFC 9457, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/AlerteApi.php`
- `src/Projet/Presentation/Api/AlertesProvider.php`
- `src/Projet/Presentation/Api/ProjetApi.php`
- `src/Projet/Presentation/Api/ProjetProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] 403 hors périmètre du CP
- [ ] OpenAPI sans rupture non annoncée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
