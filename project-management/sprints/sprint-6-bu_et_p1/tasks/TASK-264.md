# TASK-264: Sous-écran « Notes et décisions »

## Métadonnées
- **ID**: TASK-264
- **US**: US-040
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-262, TASK-261
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`FilNotes` dans `/projets/{id}/notes` (maquette `fil-notes*.html`) ; la fiche garde les dernières notes en résumé avec le lien « Tout le fil ».

## Fichiers à créer ou modifier

- `templates/projets/notes.html.twig`
- `templates/components/FilNotes.html.twig`
- `assets/styles/fil-notes.css`
- `features/projet/notes.feature`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] scénarios existants adaptés et verts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
