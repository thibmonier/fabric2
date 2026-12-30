# TASK-266: Sous-écran « Staffing »

## Métadonnées
- **ID**: TASK-266
- **US**: US-040
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-262, TASK-261
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Détail du staffing (`_staffing.html.twig`, tableau et graphique) dans `/projets/{id}/staffing` selon `staffing-projet*.html` ; la fiche garde les barres de staffing de la maquette.

## Fichiers à créer ou modifier

- `templates/projets/staffing.html.twig`
- `templates/projets/_staffing.html.twig`
- `assets/styles/staffing.css`
- `features/projet/staffing.feature`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] tableau de données lisible sans JavaScript

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
