# TASK-312: Vérification mobile des écrans livrés (375 px, clair et sombre)

## Métadonnées
- **ID**: TASK-312
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-310, TASK-329, TASK-333, TASK-357, TASK-366, TASK-375
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Lancer l'outil sur tous les écrans livrés ou modifiés : accueil du chef de projet (alertes), accueil du directeur (tuiles et sous-lignes), fiche projet (marge), staffing du projet (besoin et formulaire), « Staffing et ressources », « Finance », imports. Corriger ou consigner chaque défaut avec la décision du PO.

## Fichiers à créer ou modifier

- `var/mobile/`
- `project-management/sprints/sprint-7-staffing_finance/verification-mobile.md`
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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
