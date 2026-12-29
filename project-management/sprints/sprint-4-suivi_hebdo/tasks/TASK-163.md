# TASK-163: Section Santé du projet du point

## Métadonnées
- **ID**: TASK-163
- **US**: US-012
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-159, TASK-156, TASK-161
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Quatre cotations avec tendance (libellés), statut global, justification affichée si requise, message de rouge imposé.

## Fichiers à créer ou modifier

- `templates/components/PointHebdo.html.twig`
- `assets/styles/point-hebdo.css`

## Critères de validation

- [ ] conforme à la maquette
- [ ] statut jamais porté par la seule couleur

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
