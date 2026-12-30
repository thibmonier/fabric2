# TASK-276: API GET /api/v1/bu/chiffres?mois=

## Métadonnées
- **ID**: TASK-276
- **US**: US-020
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-275
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Opération de lecture sur la couche `StatistiquesPresentation` (modèle : `ActiviteApi`), même handler et même voter que l'écran, `mois` validé (AAAA-MM, pas dans le futur), 403 pour le CP, erreurs RFC 9457, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Api/ChiffresBuApi.php`
- `src/Statistiques/Presentation/Api/ChiffresBuProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-4 côté API : 403
- [ ] mois invalide : 422 RFC 9457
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
