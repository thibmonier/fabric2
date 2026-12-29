# TASK-149: Bloc Staffing à 8 semaines sur la fiche projet

## Métadonnées
- **ID**: TASK-149
- **US**: US-010
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-145, TASK-148
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Tableau accessible (en-têtes de colonnes et de lignes), nature ferme/provisoire en libellé, « aucune affectation », absence sans motif.

## Fichiers à créer ou modifier

- `templates/projets/voir.html.twig`
- `templates/projets/_staffing.html.twig`
- `assets/styles/staffing.css`

## Critères de validation

- [ ] conforme à la maquette

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
