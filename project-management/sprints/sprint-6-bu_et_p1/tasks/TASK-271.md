# TASK-271: Formules du CDC §10, cibles et mois de référence ; ADR-009

## Métadonnées
- **ID**: TASK-271
- **US**: US-020
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Tableau des huit chiffres : formule (TACE congés exclus, CA produit forfait et régie, marge, TJM réalisé, carnet de commandes, facturation du mois), source des données, cible par défaut (TACE 85 % ; CA produit 240 à 320 k€ d'après `dashboard-finance.html`, la fiche disait 150 à 200 k€), mois de référence. Les cibles non validées par la finance restent isolées et modifiables (ADR-003). ADR-009 des chiffres de la BU.

## Fichiers à créer ou modifier

- `docs/adr/ADR-009-chiffres-bu.md`
- `project-management/backlog/user-stories/US-020-chiffres-bu.md`
- `project-management/tech-spec.md`

## Critères de validation

- [ ] tableau formule / source / cible validé par le PO
- [ ] ADR-009 au statut accepté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
