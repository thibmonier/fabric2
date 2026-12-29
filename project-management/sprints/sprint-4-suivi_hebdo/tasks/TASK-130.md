# TASK-130: Imports : bouton « Parcourir » et colonne « Fichier »

## Métadonnées
- **ID**: TASK-130
- **US**: US-038
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-129
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Champ fichier masqué derrière un bouton « Parcourir » en français et nom du fichier choisi (Stimulus), colonne « Fichier » dans le suivi des lots.

## Fichiers à créer ou modifier

- `templates/imports/index.html.twig`
- `templates/imports/suivi.html.twig`
- `assets/controllers/`
- `assets/styles/formulaire.css`

## Critères de validation

- [ ] utilisable au clavier
- [ ] texte en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
