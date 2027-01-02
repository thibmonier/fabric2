# TASK-551: API POST /api/v1/projets/{id}/preparation-point

## Métadonnées
- **ID**: TASK-551
- **US**: US-070
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-549, TASK-550
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Opération d'écriture sans donnée persistée (proposition non publiée), mêmes handler et voter que l'écran, 404 pour un chef de projet hors périmètre, 422 RFC 9457, Content-Type `application/json` exigé, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/PreparationPointApi.php`
- `src/Projet/Presentation/Api/PreparationPointProcessor.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-6 côté API
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
