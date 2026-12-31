# TASK-371: Entrée « Finance » du menu et route de l'écran

## Métadonnées
- **ID**: TASK-371
- **US**: US-048
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-352
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Ajouter l'entrée « Finance » au menu (même mécanisme que « Staffing et ressources ») avec la route `finance` ; test d'absence pour le chef de projet. Pas de fusion avec la tâche de l'US-046 : la lane D attend la fusion de la lane C sur `Menu.php`.

## Fichiers à créer ou modifier

- `src/Shared/Presentation/Web/Coque/Menu.php`
- `tests/Unit/Shared/Presentation/Web/Coque/MenuTest.php`
- `config/routes.yaml`

## Critères de validation

- [ ] entrée visible pour le directeur et l'administrateur seulement
- [ ] entrée active sur l'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
