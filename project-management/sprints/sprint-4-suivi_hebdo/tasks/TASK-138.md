# TASK-138: Tables echeance, alerte et seuil

## Métadonnées
- **ID**: TASK-138
- **US**: US-009
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Entités `Echeance` (date, montant, statut prévu, à facturer, facturé, encaissé, date de facturation), `Alerte` et `Seuil` ; migration réversible ; CHECK « encaissée ⇒ date de facturation ».

## Fichiers à créer ou modifier

- `src/Projet/Domain/`
- `src/Projet/Infrastructure/Doctrine/`
- `migrations/`

## Critères de validation

- [ ] migration up/down/up

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
