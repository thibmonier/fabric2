# TASK-303: API de proposition de synthèse

## Métadonnées
- **ID**: TASK-303
- **US**: US-025
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-302
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`POST /api/v1/projets/{projetId}/points-hebdo/synthese` (corps : le point en cours de saisie) : le point n'existe pas encore avant sa publication et ne se modifie plus ensuite, donc le chemin de la fiche (`/points-hebdo/{id}/synthese`) ne convient pas ; mêmes handler et voter que l'écran ; 503 fonction coupée, 429 plafond, RFC 9457, OpenAPI exporté ; mettre la fiche à jour.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/SyntheseApi.php`
- `src/Projet/Presentation/Api/ProposerSyntheseProcessor.php`
- `docs/openapi.json`
- `project-management/backlog/user-stories/US-025-synthese-ia-point-hebdo.md`

## Critères de validation

- [ ] CA-4 et CA-5 côté API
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
