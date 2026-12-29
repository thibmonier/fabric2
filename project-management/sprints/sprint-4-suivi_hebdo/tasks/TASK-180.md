# TASK-180: Demander et trancher un arbitrage

## Métadonnées
- **ID**: TASK-180
- **US**: US-015
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-179
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Invariants dans le domaine (cause, 2 options, échéance) ; commande `DemanderArbitrage`, commande `RepondreArbitrage` réservée au DP ; en retard calculé avec l'horloge injectée.

## Fichiers à créer ou modifier

- `src/Projet/Domain/`
- `src/Projet/Application/DemanderArbitrage/`
- `src/Projet/Application/RepondreArbitrage/`

## Critères de validation

- [ ] CA-1 à CA-4 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
