# TASK-051: Recalcul des faits et requête IndicateursProjet

## Métadonnées
- **ID**: TASK-051
- **US**: US-006
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-049, TASK-050
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`RecalculerFaits` et requête `IndicateursProjet` : vendu, consommé, RAF, atterrissage, dérive ; RAF « non saisi » sans atterrissage trompeur ; consommé 0 sans erreur.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/`
- `src/Projet/Application/`

## Critères de validation

- [ ] CA-1, CA-2, CA-4 et CA-5 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
