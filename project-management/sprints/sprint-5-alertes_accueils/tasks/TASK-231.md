# TASK-231: Bloc décisions dans GET /api/v1/accueil du directeur

## Métadonnées
- **ID**: TASK-231
- **US**: US-018
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-230, TASK-223
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

La réponse du profil DP porte les décisions à prendre ; le profil CP ne les reçoit pas (403 sur le bloc). Mêmes handlers que l'écran ; OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Acces/Presentation/Api/AccueilApi.php`
- `src/Acces/Presentation/Api/AccueilProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-5 côté API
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
