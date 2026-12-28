# TASK-109: Historique par lot en Turbo Frame

## Métadonnées
- **ID**: TASK-109
- **US**: US-034
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-108
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Route partielle, `turbo-frame`, sélecteur de lot radiogroup, tableau Date / Valeur / Auteur avec la valeur remplacée.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/`
- `templates/projets/_historique.html.twig`

## Critères de validation

- [ ] seul le cadre se recharge

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
