# TASK-250: Vérification mobile des écrans livrés (375 px, clair et sombre)

## Métadonnées
- **ID**: TASK-250
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-248, TASK-269, TASK-281, TASK-287, TASK-296, TASK-306
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Lancer l'outil sur tous les écrans livrés ou modifiés du sprint : accueils CP, directeur et administrateur, liste et fiche projet, les cinq sous-écrans de la fiche, détail d'un chiffre de la BU, imports, point hebdomadaire avec le bloc de synthèse. Corriger ou consigner (écart admis, défilement horizontal de la liste déjà connu) chaque défaut ; joindre les captures à la revue de sprint.

## Fichiers à créer ou modifier

- `var/mobile/`
- `project-management/sprints/sprint-6-bu_et_p1/verification-mobile.md`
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

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
