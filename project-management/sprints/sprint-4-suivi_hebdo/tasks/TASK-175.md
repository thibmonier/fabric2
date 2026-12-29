# TASK-175: Live Component FilNotes

## Métadonnées
- **ID**: TASK-175
- **US**: US-014
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-171, TASK-174
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Bloc « Notes et décisions » : saisie, recherche, filtre par type, liste datée et attribuée, état vide, mobile ; mise à jour sans rechargement.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/FilNotes.php`
- `templates/components/FilNotes.html.twig`
- `assets/styles/fil-notes.css`

## Critères de validation

- [ ] conforme à la maquette
- [ ] utilisable sur mobile

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
