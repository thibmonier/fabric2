# TASK-014: Domaine LotImport, LigneImport, VO Jours et validation par ligne

## Métadonnées
- **ID**: TASK-014
- **US**: US-002
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-013
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Objets du domaine Integration et VO `Jours` (Shared). Une ligne invalide (jours négatifs…) devient une anomalie « valeur » sans bloquer les autres. TDD unitaire, Infection ≥ 80 %.

## Fichiers à créer ou modifier

- `src/Integration/Domain/`
- `src/Shared/Domain/Jours.php`
- `tests/Unit/Integration/`

## Critères de validation

- [ ] CA-5 couvert en unitaire
- [ ] MSI ≥ 80 % sur le domaine

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
