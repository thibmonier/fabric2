# TASK-030: Mesure du temps réel par story

## Métadonnées
- **ID**: TASK-030
- **US**: - (transverse)
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 0,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Le temps réel par story est tiré des horodatages `in-progress` → `review` de `.bmad/sprint-status.yaml` et reporté dans la colonne « Passé » de la rétrospective (action 4 de la rétro du sprint 1, PT-08).

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-2-fiche_projet/sprint-retro.md`

## Critères de validation

- [ ] colonne « Passé » renseignée pour 100 % des stories du sprint 2

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
