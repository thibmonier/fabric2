# TASK-555: Démonstration du sprint sur demo après merge

## Métadonnées
- **ID**: TASK-555
- **US**: - (transverse)
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-485, TASK-486, TASK-507, TASK-532, TASK-495, TASK-489, TASK-501, TASK-517, TASK-538, TASK-545, TASK-554
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Après la fusion de la PR et le déploiement : recharger le jeu fictif sur demo, puis dérouler le sprint (chef de projet : onglets de la fiche, saisie du reste à faire par profil, confrontation par profil, projet hors périmètre en 404 ; directeur : accueil et « Marge perdue » nommée, liste de Finance, préparation du point CP / DP simulée, écarts de la démonstration du sprint 8 ; administrateur : dépôt d'un export « people » fictif, dernière valeur connue d'une source indisponible, écarts entre sources) en clair et en sombre ; vérifier la première exécution du contrôle horaire des alertes (à revérifier depuis le sprint 8) ; assembler le CHANGELOG (`Tools/assembler-changelog.sh`) ; consigner les écarts dans `sprint-review.md`. US-071 (Everwin) seulement si l'exemple d'export est arrivé.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-9-sources_fiche_projet/sprint-review.md`
- `CHANGELOG.md`
- `docs/openapi.json`

## Critères de validation

- [ ] objectif du sprint démontré sur demo
- [ ] écarts consignés avec leur traitement
- [ ] CHANGELOG assemblé

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
