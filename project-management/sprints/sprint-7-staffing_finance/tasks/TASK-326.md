# TASK-326: Sous-lignes dans les stratégies facturation et intercontrat, et dans l'API

## Métadonnées
- **ID**: TASK-326
- **US**: US-044
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-325, TASK-320
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Les stratégies `FacturationDuMois` et `Intercontrat` fournissent leur sous-ligne (« 110 000 € prévus au mois · 79 % à date », « 3 personnes sans mission », « Aucune échéance prévue », « Personne sans mission »), singulier et pluriel corrects. `ChiffresBuApi` expose les mêmes champs ; OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ChiffresBu/Indicateurs/`
- `src/Statistiques/Application/ChiffresBu/ChiffreBu.php`
- `src/Statistiques/Presentation/Api/ChiffresBuApi.php`
- `docs/openapi.json`
- `tests/Unit/Statistiques/Application/ChiffresBu/`

## Critères de validation

- [ ] CA-1 à CA-4 au niveau application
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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
