# TASK-514: Écran Imports : carte « Float (export CSV) » et résumé

## Métadonnées
- **ID**: TASK-514
- **US**: US-067
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-509, TASK-513
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

`templates/imports/index.html.twig` : carte de dépôt, résumé lu (organisation, date d'export, semaines, personnes, affectations, absences, anomalies avec lien « À rattacher »), message de refus avec la première ligne fautive, confirmation et suivi comme l'import Float existant (Turbo). Conforme à `imports-float-csv*.html`.

## Fichiers à créer ou modifier

- `templates/imports/index.html.twig`
- `templates/imports/_carte_float_csv.html.twig`
- `src/Integration/Presentation/Web/ImportsController.php`
- `src/Integration/Presentation/Web/ResumeImports.php`
- `assets/styles/imports.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français
- [ ] clavier et lecteur d'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
