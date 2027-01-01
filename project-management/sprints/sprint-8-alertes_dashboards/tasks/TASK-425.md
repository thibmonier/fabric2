# TASK-425: API d'accueil : prochaines échéances et dernier contrôle

## Métadonnées
- **ID**: TASK-425
- **US**: US-055
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-424
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`AccueilApi` / `AccueilProvider` exposent `prochainesEcheances` et `dernierControle` pour le chef de projet et le directeur, mêmes handlers que l'écran ; OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Api/AccueilApi.php`
- `src/Projet/Presentation/Api/AccueilProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] parité API
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
