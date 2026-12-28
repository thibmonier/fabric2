# TASK-022: ProjetVoter et filtrage par périmètre

## Métadonnées
- **ID**: TASK-022
- **US**: US-003
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-013, TASK-008
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`ProjetVoter` (refus par défaut : CP sur ses projets, DP sur tous) et extension Doctrine de filtrage par périmètre, partagés par l'écran et l'API. Droits testés à 100 %.

## Fichiers à créer ou modifier

- `src/Acces/Infrastructure/Security/ProjetVoter.php`
- `src/Projet/Infrastructure/Doctrine/PerimetreExtension.php`

## Critères de validation

- [x] 100 % de couverture sur le voter

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [x] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [x] Tests associés passent
- [x] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
