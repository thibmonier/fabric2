# TASK-341: Commutateur `FLOAT_ACTIF` : simulation tant que le connecteur réel n'est pas activé

## Métadonnées
- **ID**: TASK-341
- **US**: US-043
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord. Décision du PO (31/12) : le jeton posé sur demo n'est pas encore le bon, on garde la simulation. `SelecteurAffectationsFloat` choisit le client réel seulement si `FLOAT_ACTIF=1` ET le jeton est posé ; sinon l'adaptateur simulé (dev, test, demo) ou le rejet journalisé (prod). L'écran Imports affiche « Float simulé » ou « Float réel ». À livrer en premier dans la lane, pour que l'import planifié de 06:00 cesse d'appeler Float avec un jeton invalide.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Float/SelecteurAffectationsFloat.php`
- `config/services.yaml`
- `templates/imports/`
- `tests/Unit/Integration/Infrastructure/Float/`
- `README.md`
- `docs/adr/ADR-010-connecteur-float.md`

## Critères de validation

- [ ] CA-5 couvert : jeton posé sans `FLOAT_ACTIF=1` → simulé, aucun appel
- [ ] `FLOAT_ACTIF=1` + jeton → client réel (testé avec MockHttpClient)
- [ ] README et ADR-010 à jour

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
