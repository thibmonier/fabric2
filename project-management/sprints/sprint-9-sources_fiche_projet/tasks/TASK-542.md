# TASK-542: API GET /api/v1/integration/ecarts

## Métadonnées
- **ID**: TASK-542
- **US**: US-069
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-541
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Opération de lecture, même handler et même voter que l'écran, 404 pour le chef de projet (CA-5), 422 RFC 9457 sur les paramètres, OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Integration/Presentation/Api/EcartsSourcesApi.php`
- `src/Integration/Presentation/Api/EcartsSourcesProvider.php`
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

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
