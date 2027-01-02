# TASK-516: Clore US-043 côté Float (« remplacée par l'import CSV ») et mode d'emploi de l'export

## Métadonnées
- **ID**: TASK-516
- **US**: US-067
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-508
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Réponse par défaut à faire valider : US-043 (Float et IA à la réalité de demo) est close côté Float, TASK-344 (essai réel par API) annulée avec la mention « remplacée par l'import CSV (US-067) » ; l'essai réel Anthropic reste consigné (fait le 01/01/2027). ADR-010 amendé ; README : comment exporter « people » depuis Float (12 semaines, sans filtre) et le déposer. Mettre à jour `.bmad/sprint-status.yaml` et le backlog par le générateur.

## Fichiers à créer ou modifier

- `project-management/backlog/user-stories/US-043-float-ia-cles-reelles.md`
- `.bmad/sprint-status.yaml`
- `docs/adr/ADR-010-connecteur-float.md`
- `README.md`

## Critères de validation

- [ ] US-043 close côté Float avec sa justification
- [ ] TASK-344 marquée annulée, non supprimée
- [ ] mode d'emploi dans le README

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
