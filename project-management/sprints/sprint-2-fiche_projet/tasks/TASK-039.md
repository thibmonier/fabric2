# TASK-039: Rejeu sans doublon

## Métadonnées
- **ID**: TASK-039
- **US**: US-005
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-038, TASK-033
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Rejeu identique : rien n'est écrit, lot marqué « déjà appliqué » ; lot corrigé : seules les lignes changées sont mises à jour ; rejeu après correspondance : les lignes reliées sont ajoutées sans dupliquer.

## Fichiers à créer ou modifier

- `src/Integration/Application/ImporterLot/`

## Critères de validation

- [ ] CA-1 à CA-3 sur PostgreSQL réel

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
