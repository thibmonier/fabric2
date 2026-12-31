# TASK-362: API des besoins d'un projet

## Métadonnées
- **ID**: TASK-362
- **US**: US-047
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-360
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`GET` et `POST /api/v1/projets/{projetId}/besoins`, mêmes handler et voter que l'écran, 422 RFC 9457 par champ, 403 hors périmètre, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/BesoinsApi.php`
- `src/Projet/Presentation/Api/DeclarerBesoinProcessor.php`
- `src/Projet/Presentation/Api/BesoinsProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-2 et CA-3 côté API
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
