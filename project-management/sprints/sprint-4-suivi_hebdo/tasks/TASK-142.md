# TASK-142: Bloc Échéancier sur la fiche projet

## Métadonnées
- **ID**: TASK-142
- **US**: US-009
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-137, TASK-139
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Tableau des échéances (date, montant, statut en libellé) et badge d'alerte ; état vide ; mêmes données que l'API.

## Fichiers à créer ou modifier

- `templates/projets/voir.html.twig`
- `templates/projets/_echeancier.html.twig`
- `assets/styles/echeancier.css`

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
