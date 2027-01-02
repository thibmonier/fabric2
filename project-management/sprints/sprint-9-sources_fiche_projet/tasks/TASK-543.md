# TASK-543: Écran « Écarts entre sources »

## Métadonnées
- **ID**: TASK-543
- **US**: US-069
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-539, TASK-541
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Route `/imports/ecarts`, tableau lisible sans JavaScript, filtres par projet et par semaine dans l'adresse, tolérance et dates des sources en en-tête, état « Aucun écart », liens depuis Imports et la liste des sources. Conforme à `ecarts-sources*.html`.

## Fichiers à créer ou modifier

- `src/Integration/Presentation/Web/EcartsSourcesController.php`
- `templates/imports/ecarts.html.twig`
- `templates/imports/index.html.twig`
- `templates/components/Coque/Menu.html.twig`
- `assets/styles/imports.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français
- [ ] tableau atteignable au clavier à 375 px

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
