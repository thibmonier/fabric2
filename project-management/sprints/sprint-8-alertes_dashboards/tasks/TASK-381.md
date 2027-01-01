# TASK-381: Vérification mobile des écrans livrés (375 px, clair et sombre)

## Métadonnées
- **ID**: TASK-381
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-422, TASK-428, TASK-440, TASK-447, TASK-452, TASK-463, TASK-470, TASK-478, TASK-396
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`Tools/verifier-mobile.sh` sur tous les écrans livrés ou modifiés : alertes (liste, détail, report), accueils chef de projet, directeur et administrateur (état sans alerte, bandeau), dashboard Projets, « Staffing et ressources » et Finance filtrés, fiche projet (risques), staffing du projet (confrontation), détail des temps, Imports, en-tête. Corriger ou consigner chaque défaut avec la décision du PO.

## Fichiers à créer ou modifier

- `var/mobile/`
- `project-management/sprints/sprint-8-alertes_dashboards/verification-mobile.md`
- `assets/styles/`

## Critères de validation

- [ ] 0 défilement horizontal de page à 375 px, en clair et en sombre
- [ ] captures jointes à la revue
- [ ] défauts restants listés avec décision du PO

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
