# TASK-535: API de fraîcheur : disponibilité et dernière valeur connue

## Métadonnées
- **ID**: TASK-535
- **US**: US-068
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-534
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

`FraicheurApi` et `FraicheurProvider` exposent `disponible`, `derniereValeurConnue` et `raison`, mêmes handler que l'écran ; OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Integration/Presentation/Api/FraicheurApi.php`
- `src/Integration/Presentation/Api/FraicheurProvider.php`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-5 couvert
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
