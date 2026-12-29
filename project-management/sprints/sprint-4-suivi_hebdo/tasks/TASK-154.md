# TASK-154: Préremplissage du point

## Métadonnées
- **ID**: TASK-154
- **US**: US-011
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-153
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Requête `PointHebdoNouveau` : valeurs de la semaine précédente et chiffres importés (consommé, RAF, atterrissage via `IndicateursProjetHandler`) ; premier point : chiffres seuls.

## Fichiers à créer ou modifier

- `src/Projet/Application/PointHebdoNouveau/`

## Critères de validation

- [ ] CA-1 et CA-2 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
