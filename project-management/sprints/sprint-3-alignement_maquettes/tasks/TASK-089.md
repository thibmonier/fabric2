# TASK-089: Composants Tableau, ColonneTri et Bandeau

## Métadonnées
- **ID**: TASK-089
- **US**: US-030
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-078
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Tableau de la maquette (en-têtes 12/600, cellules 13,5 tabular-nums, sous-ligne), colonne triable avec aria-sort, bandeau role=status.

## Fichiers à créer ou modifier

- `templates/components/Tableau.html.twig`
- `templates/components/ColonneTri.html.twig`
- `templates/components/Bandeau.html.twig`
- `assets/styles/tableau.css`

## Critères de validation

- [ ] aria-sort correct

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
