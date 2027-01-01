# TASK-387: Consigner l'essai réel Anthropic réussi sur demo

## Métadonnées
- **ID**: TASK-387
- **US**: US-043
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-384
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Le PO a ajouté des crédits (01/01/2027). Relancer `app:verifier-connecteurs` sur demo : Anthropic doit répondre « joignable » ; consigner le résultat (date, durée, sans secret) dans la fiche US-043, l'ADR-011 et la revue de sprint. TASK-344 (essai réel Float) reste ouverte et bloquée tant que le PO n'a pas de jeton Float valide : ne pas la recréer, ne pas activer `FLOAT_ACTIF`.

## Fichiers à créer ou modifier

- `project-management/backlog/user-stories/US-043-float-ia-cles-reelles.md`
- `docs/adr/ADR-011-connecteurs-externes.md`
- `project-management/sprints/sprint-8-alertes_dashboards/sprint-review.md`

## Critères de validation

- [ ] résultat de la sonde Anthropic consigné sans secret
- [ ] TASK-344 toujours ouverte avec son bloqueur daté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
