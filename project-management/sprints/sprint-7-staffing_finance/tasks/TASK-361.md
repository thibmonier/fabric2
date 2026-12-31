# TASK-361: Besoin non couvert : besoin déclaré moins affecté, par projet et par profil

## Métadonnées
- **ID**: TASK-361
- **US**: US-047
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-360
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Calcul pur du couvert : par semaine, besoin déclaré moins affectations du profil sur le projet, plancher à zéro, « Couvert » quand tout l'est (CA-4) ; exposé au staffing du projet (`Staffing` de Projet) et à `RessourcesLecture` (US-046). Lecture en une requête, sans corrélée.

## Fichiers à créer ou modifier

- `src/Projet/Application/Staffing/`
- `src/Projet/Infrastructure/Doctrine/DbalStaffingLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalRessourcesLecture.php`
- `tests/Integration/Projet/`

## Critères de validation

- [ ] CA-4 couvert en intégration
- [ ] besoin non couvert identique sur le staffing du projet et sur l'écran du directeur
- [ ] pas de requête corrélée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
