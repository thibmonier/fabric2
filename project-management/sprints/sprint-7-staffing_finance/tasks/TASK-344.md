# TASK-344: Revue DoD US-043 et essai réel sur demo

## Métadonnées
- **ID**: TASK-344
- **US**: US-043
- **Type**: [REV]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-343
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Après déploiement : lancer la sonde sur demo (`railway run php bin/console app:verifier-connecteurs`), relancer l'import Float simulé, consigner le résultat (joignable ou cause) dans la fiche et dans l'ADR-010 ; si Float répond autrement que l'ADR, ouvrir une story. Ne pas activer l'import réel sans décision du PO.

## Fichiers à créer ou modifier

- `project-management/backlog/user-stories/US-043-float-ia-cles-reelles.md`
- `docs/adr/ADR-010-connecteur-float.md`
- `changelog.d/US-043.md`

## Critères de validation

- [ ] résultat de la sonde consigné sans secret
- [ ] import simulé de demo sans anomalie hors la volontaire
- [ ] décision du PO sur l'activation du réel

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).

> **Annulée le 02/01/2027 : remplacée par l'import CSV (US-067, ADR-015).** Le PO ne peut pas obtenir de jeton Float ; la tâche est conservée pour mémoire.
