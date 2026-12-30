# TASK-257: Behat des trois écarts de la démonstration

## Métadonnées
- **ID**: TASK-257
- **US**: US-041
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-253, TASK-254, TASK-256
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

CA-1 à CA-4 ; phrases préfixées « Sur l'accueil du directeur, … » ; l'infobulle est couverte par `node --test tests/Js` (`composer test:js` s'il existe), le débordement par l'outil mobile ; parité API des décisions.

## Fichiers à créer ou modifier

- `features/accueil/ecarts-demo-sprint-5.feature`
- `tests/Behat/DecisionsContext.php`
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
