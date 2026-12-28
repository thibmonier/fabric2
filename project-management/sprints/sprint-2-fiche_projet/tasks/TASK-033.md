# TASK-033: Enregistrer une correspondance et résoudre les anomalies

## Métadonnées
- **ID**: TASK-033
- **US**: US-004
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-032
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Commande `EnregistrerCorrespondance` : refus 422 si l'identifiant interne n'existe pas ; au rejeu, l'anomalie reliée passe « résolue ».

## Fichiers à créer ou modifier

- `src/Integration/Application/`

## Critères de validation

- [ ] CA-2 et CA-4 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
