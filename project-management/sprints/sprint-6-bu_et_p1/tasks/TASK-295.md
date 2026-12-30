# TASK-295: Behat import Float, preuve GET seul et parité écran/API

## Métadonnées
- **ID**: TASK-295
- **US**: US-024
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-294
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

CA-1 à CA-5 ; scénario « jeton invalide » avec échec visible sur Imports ; test automatisé qui échoue si un verbe autre que GET atteint le transport ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses (`GET /api/v1/imports/{id}` source `float_api`) ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/integration/float.feature`
- `tests/Behat/FloatContext.php`
- `tests/Integration/Parite/`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
