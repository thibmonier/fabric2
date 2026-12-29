# TASK-210: Évaluation d'un projet : ouvrir, faire évoluer, clore

## Métadonnées
- **ID**: TASK-210
- **US**: US-016
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-207, TASK-208, TASK-209
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`EvaluerReglesProjetHandler` généralise `RecalculerEcheancesHandler` (conservé pour la règle d'échéance) : une seule alerte ouverte par projet et règle, niveau mis à jour, clôture datée quand la cause disparaît (CA-3), écriture de `sante_calculee`. Idempotent ; messages d'alerte sans donnée personnelle.

## Fichiers à créer ou modifier

- `src/Projet/Application/EvaluerRegles/EvaluerReglesProjetHandler.php`
- `src/Projet/Application/Echeancier/RecalculerEcheancesHandler.php`
- `src/Projet/Infrastructure/Doctrine/DbalAlerteRepository.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalFaitsProjetRepository.php`

## Critères de validation

- [ ] CA-2 et CA-3 couverts
- [ ] rejeu sans doublon

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
