# TASK-343: Behat de l'import Float sans anomalie et de la sonde

## Métadonnées
- **ID**: TASK-343
- **US**: US-043
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-340, TASK-342
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

CA-1 à CA-4 : import simulé appliqué avec la seule anomalie volontaire, ligne inconnue isolée, commande de sonde avec transport simulé ; la preuve « GET seul » du sprint 6 reste verte.

## Fichiers à créer ou modifier

- `features/integration/float.feature`
- `tests/Behat/FloatContext.php`
- `tests/Integration/Integration/`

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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
