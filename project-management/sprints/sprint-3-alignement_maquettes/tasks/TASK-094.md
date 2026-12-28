# TASK-094: Tri par dérive et filtre de recherche

## Métadonnées
- **ID**: TASK-094
- **US**: US-031
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-093
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Tri par défaut dérive décroissante, « non calculable » en dernier quel que soit le sens ; filtre `q` sur nom et client.

## Fichiers à créer ou modifier

- `src/Projet/Application/`

## Critères de validation

- [ ] tri et filtre testés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
