# TASK-077: Behat et vérification CSP de la navigation Turbo

## Métadonnées
- **ID**: TASK-077
- **US**: US-027
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-074, TASK-075
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Scénarios CA-1 à CA-5 ; rejouer toute la suite Behat ; contrôle de la console dans Chrome.

## Fichiers à créer ou modifier

- `features/shared/`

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

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
