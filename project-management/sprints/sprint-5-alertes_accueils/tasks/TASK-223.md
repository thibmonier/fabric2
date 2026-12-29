# TASK-223: API GET /accueil et /alertes/{id}

## Métadonnées
- **ID**: TASK-223
- **US**: US-017
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-222
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`GET /api/v1/accueil` (alertes prioritaires du profil CP), `GET /api/v1/alertes/{id}` ; mêmes handlers que l'écran, voters, RFC 9457, OpenAPI exporté ; la réponse DP est complétée par US-018.

## Fichiers à créer ou modifier

- `src/Acces/Presentation/Api/AccueilApi.php`
- `src/Acces/Presentation/Api/AccueilProvider.php`
- `src/Projet/Presentation/Api/AlerteApi.php`
- `src/Projet/Presentation/Api/AlertesProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-5 côté API : 403
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
