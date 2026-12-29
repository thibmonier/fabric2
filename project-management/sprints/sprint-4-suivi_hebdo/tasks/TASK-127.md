# TASK-127: Phrases Behat préfixées par écran et contrôle d'unicité

## Métadonnées
- **ID**: TASK-127
- **US**: - (transverse)
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Règle d'écriture « Sur la fiche projet, … » dans la consigne de rédaction des critères ; script qui échoue si deux définitions d'étapes ont la même phrase (action 3 de la rétro du sprint 3).

## Fichiers à créer ou modifier

- `project-management/definition-of-done.md`
- `Tools/verifier-etapes-behat.php`

## Critères de validation

- [ ] 0 `Ambiguous step` à la fusion des lanes du sprint 4
- [ ] le contrôle échoue sur une phrase dupliquée (testé)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
