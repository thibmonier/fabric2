# TASK-023: Requêtes ListerProjets (avec consommé) et VoirProjet

## Métadonnées
- **ID**: TASK-023
- **US**: US-003
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-022
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Requêtes applicatives renvoyant les projets du périmètre et leur consommé en jours (somme des temps), triés par nom. Pas de N+1 (≤ 15 requêtes SQL).

## Fichiers à créer ou modifier

- `src/Projet/Application/ListerProjets/`
- `src/Projet/Application/VoirProjet/`

## Critères de validation

- [x] CA-1 et CA-2 couverts en intégration

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [x] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [x] Tests associés passent
- [x] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
