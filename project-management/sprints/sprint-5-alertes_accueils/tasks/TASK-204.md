# TASK-204: Behat de la carte Facturation en retard

## Métadonnées
- **ID**: TASK-204
- **US**: US-039
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-203, TASK-193
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

CA-1 à CA-4 ; phrases préfixées « Sur l'accueil du directeur, … » ; axe-core dans les deux thèmes. Nouveau contexte `FacturationRetardContext` (chargé par motif).

## Fichiers à créer ou modifier

- `features/accueil/facturation-retard.feature`
- `tests/Behat/FacturationRetardContext.php`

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

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
