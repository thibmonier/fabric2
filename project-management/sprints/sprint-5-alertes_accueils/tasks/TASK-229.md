# TASK-229: Écarts admis de l'accueil du directeur

## Métadonnées
- **ID**: TASK-229
- **US**: US-018
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 0,5h
- **Temps passé**: 0h
- **Depends on**: TASK-201
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Relire `accueil-directeur.html`, `accueil-directeur-arbitrage.html` et leurs variantes sombres ; consigner « Marge perdue » (hors périmètre), « Cette semaine » et « 8 semaines » des projets (sans donnée), l'ordre des sections.

## Fichiers à créer ou modifier

- `project-management/backlog/user-stories/US-018-accueil-dp-decisions.md`
- `design/maquettes/accueil-directeur.html`

## Critères de validation

- [ ] écarts listés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
