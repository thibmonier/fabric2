# TASK-337: Behat des écarts de la démonstration du sprint 6

## Métadonnées
- **ID**: TASK-337
- **US**: US-042
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-334, TASK-335, TASK-336
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

CA-1 à CA-4 ; phrases préfixées « Sur l'accueil du chef de projet, … » ; le débordement éventuel est couvert par l'outil mobile.

## Fichiers à créer ou modifier

- `features/accueil/ecarts-demo-sprint-6.feature`
- `tests/Behat/AlertesContext.php`
- `tests/Behat/AccueilContext.php`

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
