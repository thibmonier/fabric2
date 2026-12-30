# TASK-294: Source Float sur l'écran Imports et bouton « Lancer l'import Float »

## Métadonnées
- **ID**: TASK-294
- **US**: US-024
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-289, TASK-293
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Ligne de la source Float dans `imports/index` (statut, date, échec lisible), bouton réservé à l'administrateur (`ImportVoter`), échec de jeton visible sans le jeton (CA-5) ; Turbo comme pour les lots CSV.

## Fichiers à créer ou modifier

- `templates/imports/index.html.twig`
- `templates/components/ResumeImports.html.twig`
- `src/Integration/Presentation/Web/ImportsController.php`
- `assets/styles/page.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] texte en français
- [ ] bouton absent pour les autres profils

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
