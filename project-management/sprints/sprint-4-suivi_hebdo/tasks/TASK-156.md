# TASK-156: Live Component PointHebdo (reste à faire, santé, note, synthèse)

## Métadonnées
- **ID**: TASK-156
- **US**: US-011
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-152, TASK-155
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Écran « Point hebdomadaire » de la maquette : sections numérotées, valeurs préremplies, responsive 375 px sans défilement horizontal, entrée de menu et action principale de la fiche activée.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/PointHebdo.php`
- `templates/components/PointHebdo.html.twig`
- `templates/projets/point_hebdo.html.twig`
- `assets/styles/point-hebdo.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] utilisable à 375 px

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
