# TASK-284: API GET /api/v1/sources/fraicheur

## Métadonnées
- **ID**: TASK-284
- **US**: US-023
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-283
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Même service que l'écran, toute session ouverte (pas de donnée sensible : code, libellé, date), erreurs RFC 9457, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Integration/Presentation/Api/FraicheurApi.php`
- `src/Integration/Presentation/Api/FraicheurProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-3 couvert
- [ ] 401 sans session
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
