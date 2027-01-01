# TASK-409: API GET /api/v1/alertes/controle et droit de lecture

## Métadonnées
- **ID**: TASK-409
- **US**: US-056
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-407
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. Opération de lecture (dernier contrôle, résultat, `enRetard`), droit directeur et administrateur par un voter, 403 pour le chef de projet (CA-5), RFC 9457, OpenAPI exporté. Même handler que le bandeau de l'accueil de l'administrateur.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/ControleAlertesApi.php`
- `src/Projet/Presentation/Api/ControleAlertesProvider.php`
- `src/Projet/Presentation/DroitProjets.php`
- `docs/openapi.json`
- `tests/Integration/Parite/`

## Critères de validation

- [ ] CA-5 côté API : 403
- [ ] OpenAPI exporté
- [ ] même handler que l'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
